<?php

namespace App\Services;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatusEnum;
use App\Models\Notification;
use App\Models\NotificationStatus;
use App\Services\Providers\EmailProviderMock;
use App\Services\Providers\SmsProviderMock;
use App\Services\Providers\TemporaryProviderException;
use Illuminate\Support\Facades\DB;

class NotificationDispatcher
{
    public function __construct(
        private NotificationProducer $producer,
        private EmailProviderMock $emailProvider,
        private SmsProviderMock $smsProvider,
    ) {}

    public function handle(int $notificationId): void
    {
        DB::transaction(function () use ($notificationId) {
            $notification = Notification::lockForUpdate()->find($notificationId);

            if (!$notification) {
                return;
            }

            if (in_array($notification->status, [NotificationStatusEnum::SENT, NotificationStatusEnum::DELIVERED, NotificationStatusEnum::DISCARDED], true)) {
                return;
            }

            if ($notification->status !== NotificationStatusEnum::QUEUED) {
                return;
            }

            $maxAttempts = (int) env('MAX_RETRY_ATTEMPTS', 5);
            $notification->attempts += 1;

            try {
                $result = $this->sendToProvider($notification);

                if ($result['status'] === NotificationStatusEnum::DISCARDED) {
                    $notification->status = NotificationStatusEnum::DISCARDED;
                    $notification->save();

                    NotificationStatus::create([
                        'notification_id' => $notification->id,
                        'status' => NotificationStatusEnum::DISCARDED,
                        'metadata' => ['reason' => $result['error'] ?? 'invalid_destination'],
                        'created_at' => now(),
                    ]);

                    return;
                }

                $notification->status = NotificationStatusEnum::SENT;
                $notification->provider_message_id = $result['provider_message_id'] ?? null;
                $notification->save();

                NotificationStatus::create([
                    'notification_id' => $notification->id,
                    'status' => NotificationStatusEnum::SENT,
                    'metadata' => ['provider_message_id' => $notification->provider_message_id],
                    'created_at' => now(),
                ]);

                $notification->status = NotificationStatusEnum::DELIVERED;
                $notification->save();

                NotificationStatus::create([
                    'notification_id' => $notification->id,
                    'status' => NotificationStatusEnum::DELIVERED,
                    'metadata' => ['provider_message_id' => $notification->provider_message_id],
                    'created_at' => now(),
                ]);
            } catch (TemporaryProviderException $e) {
                if ($notification->attempts >= $maxAttempts) {
                    $notification->status = NotificationStatusEnum::DISCARDED;
                    $notification->save();

                    NotificationStatus::create([
                        'notification_id' => $notification->id,
                        'status' => NotificationStatusEnum::DISCARDED,
                        'metadata' => ['reason' => 'max_retries'],
                        'created_at' => now(),
                    ]);

                    return;
                }

                $notification->status = NotificationStatusEnum::QUEUED;
                $notification->save();

                NotificationStatus::create([
                    'notification_id' => $notification->id,
                    'status' => NotificationStatusEnum::QUEUED,
                    'metadata' => ['reason' => 'temporary_provider_error'],
                    'created_at' => now(),
                ]);

                $this->producer->publish($notification->id, $notification->priority);
            }
        });
    }

    private function sendToProvider(Notification $notification): array
    {
        if ($notification->channel === NotificationChannel::EMAIL) {
            return $this->emailProvider->send($notification->subscriber_id, $notification->message);
        }

        return $this->smsProvider->send($notification->subscriber_id, $notification->message);
    }
}
