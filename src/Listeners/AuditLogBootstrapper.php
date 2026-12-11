<?php

declare(strict_types=1);

namespace Panelume\Listeners;

use Illuminate\Support\Facades\Event;
use Panelume\Events\ResourceCreated;
use Panelume\Events\ResourceDeleted;
use Panelume\Events\ResourceUpdated;

class AuditLogBootstrapper
{
    public function register(): void
    {
        Event::listen(ResourceCreated::class, LogResourceCreated::class);
        Event::listen(ResourceUpdated::class, LogResourceUpdated::class);
        Event::listen(ResourceDeleted::class, LogResourceDeleted::class);
    }

    public static function boot(): void
    {
        (new self)->register();
    }
}
