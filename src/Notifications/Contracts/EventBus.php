<?php

declare(strict_types=1);

namespace Panelume\Notifications\Contracts;

interface EventBus
{
    public function push(int $userId, string $type, array $data): void;

    public function poll(int $userId): array;

    public function registerConnection(int $userId): void;

    public function unregisterConnection(int $userId): void;

    public function getConnectionCount(int $userId): int;
}
