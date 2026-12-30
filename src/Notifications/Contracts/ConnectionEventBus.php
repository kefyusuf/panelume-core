<?php

declare(strict_types=1);

namespace Panelume\Notifications\Contracts;

interface ConnectionEventBus
{
    public function pollConnection(int $userId, string $lease): array;
}
