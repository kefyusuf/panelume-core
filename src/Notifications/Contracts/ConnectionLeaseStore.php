<?php

declare(strict_types=1);

namespace Panelume\Notifications\Contracts;

interface ConnectionLeaseStore
{
    public function reserveConnection(int $userId, int $limit, int $lifetime): ?string;

    public function releaseConnection(int $userId, string $lease): void;
}
