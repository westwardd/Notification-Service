<?php

namespace Tests\Feature;

use App\Models\Broadcast;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IdempotencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_idempotency_key_deduplicates_broadcasts(): void
    {
        $payload = [
            'channel' => 'email',
            'message' => 'Hello',
            'recipients' => [1, 2, 3],
            'priority' => 'marketing',
        ];

        $headers = ['Idempotency-Key' => 'idem-123'];

        $first = $this->postJson('/api/v1/broadcasts', $payload, $headers);
        $first->assertStatus(202);

        $second = $this->postJson('/api/v1/broadcasts', $payload, $headers);
        $second->assertStatus(200);
        $second->assertJson(['deduplicated' => true]);

        $this->assertCount(1, Broadcast::all());
    }
}
