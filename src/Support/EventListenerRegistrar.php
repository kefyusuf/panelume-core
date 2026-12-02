<?php

declare(strict_types=1);

namespace Panelume\Support;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Event;
use Panelume\Events\NotificationCreated;
use Panelume\Listeners\AuditLogBootstrapper;
use Panelume\Listeners\Auth\LogFailedLoginListener;
use Panelume\Listeners\Auth\LogLoginListener;
use Panelume\Listeners\Auth\LogLogoutListener;
use Panelume\Listeners\Auth\LogPasswordResetListener;
use Panelume\Notifications\SseEventBus;
use Panelume\Services\ActivityLogger;

class EventListenerRegistrar
{
    public function __construct(
        private PackageClassAvailability $availability,
        private SseEventBus $eventBus
    ) {}

    public function register(): void
    {
        $eventBus = $this->eventBus;

        Event::listen(NotificationCreated::class, function ($event) use ($eventBus) {
            $eventBus->push(
                $event->notification->user_id,
                'notification.new',
                [
                    'id' => $event->notification->id,
                    'type' => $event->notification->type,
                    'title' => $event->notification->title,
                    'body' => $event->notification->body,
                    'created_at' => $event->notification->created_at->toIso8601String(),
                ]
            );
        });

        if (!$this->availability->isAvailable(ActivityLogger::class)) {
            return;
        }

        AuditLogBootstrapper::boot();

        if (!config('fastpanel.audit.auth_events', true)) {
            return;
        }

        Event::listen(Login::class, LogLoginListener::class);
        Event::listen(Logout::class, LogLogoutListener::class);
        Event::listen(Failed::class, LogFailedLoginListener::class);
        Event::listen(PasswordReset::class, LogPasswordResetListener::class);
    }
}
