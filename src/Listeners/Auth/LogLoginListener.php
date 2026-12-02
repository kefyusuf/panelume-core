<?php

declare(strict_types=1);

namespace Panelume\Listeners\Auth;

use Illuminate\Auth\Events\Login;
use Panelume\Services\ActivityLogger;

class LogLoginListener
{
    public function __construct(
        private ActivityLogger $logger,
    ) {}

    public function handle(Login $event): void
    {
        $this->logger->logAuthEvent('auth.login', $event->user, [
            'guard' => $event->guard,
            'remember' => $event->remember,
        ]);
    }
}
