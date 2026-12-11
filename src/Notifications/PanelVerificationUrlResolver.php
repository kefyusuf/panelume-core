<?php

declare(strict_types=1);

namespace Panelume\Notifications;

use Closure;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;

final class PanelVerificationUrlResolver
{
    private ?Closure $hostCallback = null;

    private ?Closure $installedCallback = null;

    public function install(): void
    {
        $this->ensureStandardListener();

        if ($this->installedCallback !== null && VerifyEmail::$createUrlCallback === $this->installedCallback) {
            return;
        }

        $existing = VerifyEmail::$createUrlCallback;
        $this->hostCallback = $existing instanceof Closure ? $existing : null;
        $this->installedCallback = function (object $notifiable): string {
            $context = app(PanelVerificationContext::class);
            if ($context->hasContext()) {
                return $context->verificationUrl($notifiable);
            }

            if ($this->hostCallback !== null) {
                return ($this->hostCallback)($notifiable);
            }

            return URL::temporarySignedRoute(
                'verification.verify',
                Carbon::now()->addMinutes(Config::get('auth.verification.expire', 60)),
                [
                    'id' => $notifiable->getKey(),
                    'hash' => sha1($notifiable->getEmailForVerification()),
                ],
            );
        };

        VerifyEmail::createUrlUsing($this->installedCallback);
    }

    private function ensureStandardListener(): void
    {
        /** @var mixed $events */
        $events = app('events');
        if (! $events instanceof Dispatcher) {
            return;
        }

        $listeners = $events->getRawListeners()[Registered::class] ?? [];
        foreach ($listeners as $listener) {
            if ($listener === SendEmailVerificationNotification::class
                || (is_array($listener) && ($listener[0] ?? null) === SendEmailVerificationNotification::class)) {
                return;
            }
        }

        $events->listen(Registered::class, SendEmailVerificationNotification::class);
    }
}
