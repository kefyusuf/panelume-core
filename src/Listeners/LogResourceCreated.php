<?php

declare(strict_types=1);

namespace Panelume\Listeners;

use Panelume\Events\ResourceCreated;
use Panelume\Services\ActivityLogger;

class LogResourceCreated
{
    public function __construct(
        private ActivityLogger $logger,
    ) {}

    public function handle(ResourceCreated $event): void
    {
        $this->logger->logCreated($event->resource, $event->record, $event->data);
    }
}
