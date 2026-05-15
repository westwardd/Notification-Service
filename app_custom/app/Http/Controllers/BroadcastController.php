<?php

namespace App\Http\Controllers;

use App\Enums\NotificationChannel;
use App\Enums\NotificationPriority;
use App\Enums\NotificationStatusEnum;
use App\Models\Broadcast;
use App\Models\Notification;
use App\Models\NotificationStatus;
use App\Services\IdempotencyService;
use App\Services\NotificationProducer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class BroadcastController extends Controller
{
    public function store(Request $request, IdempotencyService $idempotency, NotificationProducer $producer)
    {
        $validated = $request->validate([
            'channel' => ['required', Rule::in(NotificationChannel::values())],
            'message' => ['required', 'string', 'max:1000'],
            'recipients' => ['required', 'array', 'min:1'],
            'recipients.*' => ['integer', 'min:1'],
            'priority' => ['required', Rule::in(NotificationPriority::values())],
        ]);

        $idempotencyKey = $request->header('Idempotency-Key');

        if ($idempotencyKey) {
            $existing = $idempotency->findBroadcast($idempotencyKey);
            if ($existing) {
                return response()->json([
                    'broadcast_id' => $existing->id,
                    'queued' => $existing->notifications()->count(),
                    'deduplicated' => true,
                ], Response::HTTP_OK);
            }
        }

        $broadcast = null;
        $notificationIds = [];

        DB::transaction(function () use (&$broadcast, &$notificationIds, $validated, $idempotencyKey) {
            $broadcast = Broadcast::create([
                'channel' => $validated['channel'],
                'message' => $validated['message'],
                'priority' => $validated['priority'],
                'idempotency_key' => $idempotencyKey,
            ]);

            foreach ($validated['recipients'] as $subscriberId) {
                $notification = Notification::create([
                    'broadcast_id' => $broadcast->id,
                    'subscriber_id' => $subscriberId,
                    'channel' => $validated['channel'],
                    'message' => $validated['message'],
                    'priority' => $validated['priority'],
                    'status' => NotificationStatusEnum::QUEUED,
                    'attempts' => 0,
                ]);

                NotificationStatus::create([
                    'notification_id' => $notification->id,
                    'status' => NotificationStatusEnum::QUEUED,
                    'metadata' => ['source' => 'api'],
                ]);

                $notificationIds[] = $notification->id;
            }
        });

        if ($idempotencyKey) {
            $idempotency->storeBroadcast($idempotencyKey, $broadcast->id);
        }

        foreach ($notificationIds as $notificationId) {
            $producer->publish($notificationId, $validated['priority']);
        }

        return response()->json([
            'broadcast_id' => $broadcast->id,
            'queued' => count($notificationIds),
            'deduplicated' => false,
        ], Response::HTTP_ACCEPTED);
    }
}
