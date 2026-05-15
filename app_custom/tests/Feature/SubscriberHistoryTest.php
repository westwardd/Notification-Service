<?php

namespace Tests\Feature;

use App\Enums\NotificationPriority;
use App\Models\Notification;
use App\Services\NotificationDispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriberHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_subscriber_history_returns_statuses(): void
    {
        $this->postJson('/api/v1/broadcasts', [
            'channel' => 'sms',
            'message' => 'History test',
            'recipients' => [5],
            'priority' => NotificationPriority::MARKETING,
        ], [
            'Idempotency-Key' => 'history-1',
        ])->assertStatus(202);

        $notification = Notification::first();
        app(NotificationDispatcher::class)->handle($notification->id);

        $response = $this->getJson('/api/v1/subscribers/5/notifications');
        $response->assertStatus(200);
        $response->assertJsonPath('subscriber_id', 5);
        $response->assertJsonPath('notifications.0.id', $notification->id);
    }
}
