<?php

declare(strict_types=1);

namespace Panelume\Listeners\Auth;

use Illuminate\Auth\Events\Logout;
use Panelume\Services\ActivityLogger;

class LogLogoutListener
{
    public function __construct(
        private ActivityLogger $logger,
    ) {}

    public function handle(Logout $event): void
    {
        $this->logger->logAuthEvent('auth.logout', $event->user, [
            'guard' => $event->guard,
        ]);
    }
}
