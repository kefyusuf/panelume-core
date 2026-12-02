<?php

declare(strict_types=1);

namespace Panelume\Notifications\Buses;

use Illuminate\Redis\Connections\Connection;
use Illuminate\Redis\Connections\PhpRedisConnection;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Panelume\Notifications\Contracts\ConnectionLeaseStore;
use Panelume\Notifications\Contracts\EventBus;

class RedisPubSubBus implements ConnectionLeaseStore, EventBus
{
    private const CHANNEL_PREFIX = 'fastpanel:sse:';

    private function channel(int $userId): string
    {
        return self::CHANNEL_PREFIX."user:{$userId}";
    }

    public function push(int $userId, string $type, array $data): void
    {
        $redis = Redis::connection();

        try {
            $redis->command('ping');
        } catch (\Throwable) {
            throw new \RuntimeException('Redis is not connected. Cannot push SSE event.');
        }

        $event = json_encode(['type' => $type, 'data' => $data, 'timestamp' => microtime(true)]);
        $redis->command('publish', [$this->channel($userId), $event]);
    }

    public function poll(int $userId): array
    {
        // Redis pub/sub is push-based; polling is not applicable.
        // For true real-time, use a persistent connection with subscribe.
        // This implementation keeps the interface contract but returns empty
        // since polling is handled by the SSE controller via subscribe mechanism.
        return [];
    }

    public function registerConnection(int $userId): void
    {
        $redis = Redis::connection();

        try {
            $redis->command('ping');
        } catch (\Throwable) {
            throw new \RuntimeException('Redis is not connected.');
        }

        $key = $this->connectionCountKey($userId);
        $ttl = 300;
        $redis->command('eval', [
            "local c = redis.call('INCR', KEYS[1]); redis.call('EXPIRE', KEYS[1], ARGV[1]); return c;",
            [$key, $ttl],
            1,
        ]);
    }

    public function unregisterConnection(int $userId): void
    {
        $redis = Redis::connection();
        $key = $this->connectionCountKey($userId);
        $count = max(0, (int) $redis->command('get', [$key]) - 1);
        if ($count <= 0) {
            $redis->command('del', [$key]);
        } else {
            $redis->command('set', [$key, $count, 'EX', 300]);
        }
    }

    public function getConnectionCount(int $userId): int
    {
        $redis = Redis::connection();

        return (int) $redis->command('get', [$this->connectionCountKey($userId)])
            + (int) $redis->command('zcount', [$this->leaseKey($userId), '('.now()->getTimestamp(), '+inf']);
    }

    public function reserveConnection(int $userId, int $limit, int $lifetime): ?string
    {
        /** @var Connection $redis */
        $redis = Redis::connection();
        $available = $limit - (int) $redis->command('get', [$this->connectionCountKey($userId)]);
        if ($available <= 0) {
            return null;
        }

        $lease = (string) Str::uuid();
        $script = <<<'LUA'
local now = tonumber(redis.call('TIME')[1])
redis.call('ZREMRANGEBYSCORE', KEYS[1], '-inf', now)
if redis.call('ZCARD', KEYS[1]) >= tonumber(ARGV[1]) then
    return 0
end
redis.call('ZADD', KEYS[1], now + tonumber(ARGV[2]), ARGV[3])
local maxLease = redis.call('ZREVRANGE', KEYS[1], 0, 0, 'WITHSCORES')
redis.call('EXPIREAT', KEYS[1], tonumber(maxLease[2]))
return 1
LUA;

        $arguments = [$this->leaseKey($userId), $available, $lifetime, $lease];
        $reserved = $redis instanceof PhpRedisConnection
            ? $redis->eval($script, 1, ...$arguments)
            : $redis->command('eval', [$script, 1, ...$arguments]);

        return $reserved ? $lease : null;
    }

    public function releaseConnection(int $userId, string $lease): void
    {
        Redis::connection()->command('zrem', [$this->leaseKey($userId), $lease]);
    }

    private function leaseKey(int $userId): string
    {
        return "fastpanel:sse:leases:{$userId}";
    }

    private function connectionCountKey(int $userId): string
    {
        return "fastpanel:sse:connections:{$userId}";
    }
}
