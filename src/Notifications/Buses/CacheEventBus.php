<?php

declare(strict_types=1);

namespace Panelume\Notifications\Buses;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Panelume\Notifications\Contracts\ConnectionEventBus;
use Panelume\Notifications\Contracts\ConnectionLeaseStore;
use Panelume\Notifications\Contracts\EventBus;

class CacheEventBus implements ConnectionEventBus, ConnectionLeaseStore, EventBus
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

        Cache::lock($this->leaseKey($userId).'.lock', 3)->block(1, function () use ($key, $event, $userId) {
            $events = Cache::get($key, []);
            $events[] = $event;
            Cache::put($key, $events, now()->addMinutes(1));

            foreach ($this->activeLeases($this->leaseKey($userId)) as $lease => $expires) {
                $queue = $this->queueKey($userId, $lease);
                $pending = Cache::get($queue, []);
                $pending[] = $event;
                Cache::put($queue, $pending, min(60, max(1, $expires - now()->getTimestamp())));
            }
        });
    }

    public function poll(int $userId): array
    {
        return Cache::lock($this->leaseKey($userId).'.lock', 3)->block(1, function () use ($userId): array {
            $key = $this->cacheKey($userId);
            $events = Cache::get($key, []);
            Cache::forget($key);

            return $events;
        });
    }

    public function pollConnection(int $userId, string $lease): array
    {
        $queue = $this->queueKey($userId, $lease);
        if (Cache::get($queue, []) === []) {
            return [];
        }

        try {
            return Cache::lock($this->leaseKey($userId).'.lock', 3)->block(1, function () use ($userId, $lease, $queue): array {
                if (! isset($this->activeLeases($this->leaseKey($userId))[$lease])) {
                    return [];
                }

                $events = Cache::get($queue, []);
                Cache::forget($queue);
                if ($events !== []) {
                    Cache::forget($this->cacheKey($userId));
                }

                return $events;
            });
        } catch (LockTimeoutException) {
            return [];
        }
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
                $first = $leases === [];
                $leases[$lease] = now()->getTimestamp() + $lifetime;

                if (!$this->storeLeases($key, $leases)) {
                    return null;
                }
                if ($first) {
                    $pending = Cache::get($this->cacheKey($userId), []);
                    if ($pending !== []) {
                        Cache::put($this->queueKey($userId, $lease), $pending, min(60, max(1, $lifetime)));
                        Cache::forget($this->cacheKey($userId));
                    }
                }

                return $lease;
            });
        } catch (LockTimeoutException) {
            return null;
        }
    }

    public function releaseConnection(int $userId, string $lease): void
    {
        $key = $this->leaseKey($userId);
        $leases = (array) Cache::get($key, []);
        $remaining = (int) ($leases[$lease] ?? 0) - now()->getTimestamp();
        if ($remaining > 0) {
            $releasedKey = $key.':released';
            try {
                Cache::lock($releasedKey.'.lock', 3)->block(3, function () use ($releasedKey, $lease, $leases): void {
                    $now = now()->getTimestamp();
                    $released = array_filter((array) Cache::get($releasedKey, []), static fn (int $expires): bool => $expires > $now);
                    $released[$lease] = $leases[$lease];
                    Cache::put($releasedKey, $released, max(1, max($released) - $now));
                });
            } catch (LockTimeoutException $exception) {
                report($exception);
            }
        }
        Cache::forget($this->queueKey($userId, $lease));
    }

    private function leaseKey(int $userId): string
    {
        return "fastpanel:sse:leases:{$userId}";
    }

    private function queueKey(int $userId, string $lease): string
    {
        return $this->cacheKey($userId).':lease:'.$lease;
    }

    private function activeLeases(string $key): array
    {
        $now = now()->getTimestamp();
        $leases = array_filter((array) Cache::get($key, []), static fn (int $expires): bool => $expires > $now);
        if ($leases === []) {
            return [];
        }
        $released = (array) Cache::get($key.':released', []);

        return array_diff_key($leases, $released);
    }

    private function storeLeases(string $key, array $leases): bool
    {
        if ($leases === []) {
            return Cache::forget($key);
        }

        return Cache::put($key, $leases, max(1, max($leases) - now()->getTimestamp()));
    }
}
