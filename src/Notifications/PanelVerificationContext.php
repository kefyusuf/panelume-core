<?php

declare(strict_types=1);

namespace Panelume\Notifications;

use Panelume\Access\ExecutionContextInvariantException;

final class PanelVerificationContext
{
    private ?string $panelId = null;

    private ?string $routeName = null;

    public function publish(string $panelId, string $routeName): void
    {
        if ($this->panelId !== null || $panelId === '' || $routeName === '') {
            throw new ExecutionContextInvariantException('Panel verification context cannot be republished or empty.');
        }

        $this->panelId = $panelId;
        $this->routeName = $routeName;
    }

    public function clear(): void
    {
        $this->panelId = null;
        $this->routeName = null;
    }

    public function hasContext(): bool
    {
        return $this->panelId !== null && $this->routeName !== null;
    }

    public function verificationUrl(object $notifiable): string
    {
        if (! $this->hasContext()) {
            throw new ExecutionContextInvariantException('Panel verification context is unavailable.');
        }

        return (new PanelVerifyEmail($this->panelId, $this->routeName))->urlFor($notifiable);
    }
}
