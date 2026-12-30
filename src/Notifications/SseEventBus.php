<?php

declare(strict_types=1);

namespace Panelume\Notifications;

use Illuminate\Support\Facades\App;
use Panelume\Notifications\Buses\CacheEventBus;
use Panelume\Notifications\Buses\RedisPubSubBus;
use Panelume\Notifications\Contracts\ConnectionEventBus;
use Panelume\Notifications\Contracts\ConnectionLeaseStore;
use Panelume\Notifications\Contracts\EventBus;

class SseEventBus implements EventBus
{
    private (EventBus&ConnectionLeaseStore)|null $driver = null;

    private function driver(): EventBus&ConnectionLeaseStore
    {
        if ($this->driver === null) {
            $this->driver = $this->resolveDriver();
        }

        return $this->driver;
    }

    private function resolveDriver(): EventBus&ConnectionLeaseStore
    {
        // If cache driver is redis, prefer RedisPubSubBus for true real-time
        $cacheDriver = config('cache.default');
        $driver = config('fastpanel.notifications.sse.driver', 'auto');

        if ($driver === 'redis' || ($driver === 'auto' && $cacheDriver === 'redis')) {
            try {
                if (class_exists('\Illuminate\Support\Facades\Redis') && App::bound('redis')) {
                    return App::make(RedisPubSubBus::class);
                }
            } catch (\Exception $e) {
                // Fall through to cache-based
            }
        }

        return App::make(CacheEventBus::class);
    }

    public function push(int $userId, string $type, array $data): void
    {
        $this->driver()->push($userId, $type, $data);
    }

    public function poll(int $userId): array
    {
        return $this->driver()->poll($userId);
    }

    public function pollConnection(int $userId, string $lease): array
    {
        $driver = $this->driver();

        return $driver instanceof ConnectionEventBus
            ? $driver->pollConnection($userId, $lease)
            : $driver->poll($userId);
    }

    public function registerConnection(int $userId): void
    {
        $this->driver()->registerConnection($userId);
    }

    public function unregisterConnection(int $userId): void
    {
        $this->driver()->unregisterConnection($userId);
    }

    public function reserveConnection(int $userId, int $limit, int $lifetime): ?string
    {
        return $this->driver()->reserveConnection($userId, $limit, $lifetime);
    }

    public function releaseConnection(int $userId, string $lease): void
    {
        $this->driver()->releaseConnection($userId, $lease);
    }

    public function getConnectionCount(int $userId): int
    {
        return $this->driver()->getConnectionCount($userId);
    }
}
