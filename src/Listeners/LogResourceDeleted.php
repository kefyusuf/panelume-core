<?php

declare(strict_types=1);

namespace Panelume\Listeners;

use Panelume\Events\ResourceDeleted;
use Panelume\Services\ActivityLogger;

class LogResourceDeleted
{
    public function __construct(
        private ActivityLogger $logger,
    ) {}

    public function handle(ResourceDeleted $event): void
    {
        $this->logger->logDeleted($event->resource, $event->record);
    }
}
