<?php

declare(strict_types=1);

namespace Panelume\Listeners\Auth;

use Illuminate\Auth\Events\PasswordReset;
use Panelume\Services\ActivityLogger;

class LogPasswordResetListener
{
    public function __construct(
        private ActivityLogger $logger,
    ) {}

    public function handle(PasswordReset $event): void
    {
        $this->logger->logAuthEvent('auth.password_reset', $event->user);
    }
}
