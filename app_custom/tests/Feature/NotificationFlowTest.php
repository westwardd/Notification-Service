<?php

namespace Tests\Feature;

use App\Enums\NotificationPriority;
use App\Enums\NotificationStatusEnum;
use App\Models\Notification;
use App\Services\NotificationDispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_broadcast_flow_updates_statuses(): void
    {
        $response = $this->postJson('/api/v1/broadcasts', [
            'channel' => 'sms',
            'message' => 'Test message',
            'recipients' => [1, 2, 10],
            'priority' => NotificationPriority::TRANSACTIONAL,
        ], [
            'Idempotency-Key' => 'flow-1',
        ]);

        $response->assertStatus(202);

        $notifications = Notification::all();
        $this->assertCount(3, $notifications);
        $this->assertTrue($notifications->every(fn ($n) => $n->status === NotificationStatusEnum::QUEUED));

        $dispatcher = app(NotificationDispatcher::class);
        foreach ($notifications as $notification) {
            $dispatcher->handle($notification->id);
        }

        $notifications = Notification::all();
        $this->assertTrue($notifications->where('subscriber_id', 10)->first()->status === NotificationStatusEnum::DISCARDED);
        $this->assertTrue($notifications->where('subscriber_id', 1)->first()->status === NotificationStatusEnum::DELIVERED);
    }
}
