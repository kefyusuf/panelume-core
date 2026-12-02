<?php

declare(strict_types=1);

namespace Panelume\Listeners;

use Panelume\Events\ResourceUpdated;
use Panelume\Services\ActivityLogger;

class LogResourceUpdated
{
    public function __construct(
        private ActivityLogger $logger,
    ) {}

    public function handle(ResourceUpdated $event): void
    {
        $this->logger->logUpdated($event->resource, $event->record, $event->original, $event->changes);
    }
}
