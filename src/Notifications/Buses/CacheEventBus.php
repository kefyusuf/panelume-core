<?php

declare(strict_types=1);

namespace Panelume\Notifications\Buses;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Panelume\Notifications\Contracts\ConnectionLeaseStore;
use Panelume\Notifications\Contracts\EventBus;

class CacheEventBus implements ConnectionLeaseStore, EventBus
{
    private function cacheKey(int $userId): string
    {
        return "fastpanel:sse:user:{$userId}";
    }

    private function connectionCountKey(int $userId): string
    {
        return "fastpanel:sse:connections:{$userId}";
    }

    public function push(int $userId, string $type, array $data): void
    {
        $event = ['type' => $type, 'data' => $data, 'timestamp' => microtime(true)];
        $key = $this->cacheKey($userId);

        Cache::lock($key.'.lock', 2)->block(1, function () use ($key, $event) {
            $events = Cache::get($key, []);
            $events[] = $event;
            Cache::put($key, $events, now()->addMinutes(1));
        });
    }

    public function poll(int $userId): array
    {
        $key = $this->cacheKey($userId);
        $events = Cache::get($key, []);
        if (!empty($events)) {
            Cache::forget($key);
        }

        return $events;
    }

    public function registerConnection(int $userId): void
    {
        $key = $this->connectionCountKey($userId);
        Cache::increment($key);
    }

    public function unregisterConnection(int $userId): void
    {
        $key = $this->connectionCountKey($userId);
        $count = max(0, (int) Cache::get($key, 0) - 1);
        if ($count === 0) {
            Cache::forget($key);
        } else {
            Cache::put($key, $count, now()->addMinutes(5));
        }
    }

    public function getConnectionCount(int $userId): int
    {
        return (int) Cache::get($this->connectionCountKey($userId), 0)
            + count($this->activeLeases($this->leaseKey($userId)));
    }

    public function reserveConnection(int $userId, int $limit, int $lifetime): ?string
    {
        $key = $this->leaseKey($userId);

        try {
            return Cache::lock($key.'.lock', 3)->block(1, function () use ($key, $userId, $limit, $lifetime): ?string {
                $leases = $this->activeLeases($key);
                $legacyCount = (int) Cache::get($this->connectionCountKey($userId), 0);
                if (count($leases) + $legacyCount >= $limit) {
                    return null;
                }

                $lease = (string) Str::uuid();
                $leases[$lease] = now()->getTimestamp() + $lifetime;

                return $this->storeLeases($key, $leases) ? $lease : null;
            });
        } catch (LockTimeoutException) {
            return null;
        }
    }

    public function releaseConnection(int $userId, string $lease): void
    {
        $key = $this->leaseKey($userId);
        try {
            Cache::lock($key.'.lock', 3)->block(1, function () use ($key, $lease): void {
                $leases = $this->activeLeases($key);
                unset($leases[$lease]);
                $this->storeLeases($key, $leases);
            });
        } catch (LockTimeoutException $exception) {
            report($exception);
        }
    }

    private function leaseKey(int $userId): string
    {
        return "fastpanel:sse:leases:{$userId}";
    }

    private function activeLeases(string $key): array
    {
        $now = now()->getTimestamp();

        return array_filter((array) Cache::get($key, []), static fn (int $expires): bool => $expires > $now);
    }

    private function storeLeases(string $key, array $leases): bool
    {
        if ($leases === []) {
            return Cache::forget($key);
        }

        return Cache::put($key, $leases, max(1, max($leases) - now()->getTimestamp()));
    }
}
