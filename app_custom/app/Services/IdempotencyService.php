<?php

namespace App\Services;

use App\Models\Broadcast;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;

class IdempotencyService
{
    public function findBroadcast(string $key): ?Broadcast
    {
        $cacheKey = $this->cacheKey($key);
        $broadcastId = $this->getStore() === 'cache'
            ? Cache::get($cacheKey)
            : Redis::get($cacheKey);

        if ($broadcastId) {
            return Broadcast::find($broadcastId);
        }

        return null;
    }

    public function storeBroadcast(string $key, int $broadcastId): void
    {
        $ttl = (int) (env('IDEMPOTENCY_TTL_SECONDS', 3600));
        if ($this->getStore() === 'cache') {
            Cache::put($this->cacheKey($key), $broadcastId, $ttl);
            return;
        }

        Redis::setex($this->cacheKey($key), $ttl, $broadcastId);
    }

    private function cacheKey(string $key): string
    {
        return 'idempotency:broadcast:' . $key;
    }

    private function getStore(): string
    {
        return env('IDEMPOTENCY_STORE', 'redis');
    }
}
