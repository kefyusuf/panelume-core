<?php

declare(strict_types=1);

namespace Panelume\Listeners\Auth;

use Illuminate\Auth\Events\Failed;
use Panelume\Services\ActivityLogger;

class LogFailedLoginListener
{
    public function __construct(
        private ActivityLogger $logger,
    ) {}

    public function handle(Failed $event): void
    {
        $this->logger->logAuthEvent('auth.login_failed', $event->user, [
            'guard' => $event->guard,
            'credentials' => array_keys($event->credentials),
        ]);
    }
}
