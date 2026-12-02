<?php

declare(strict_types=1);

namespace Panelume\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;

final class PanelVerifyEmail extends VerifyEmail
{
    public function __construct(
        public readonly string $panelId,
        public readonly string $routeName,
    ) {}

    protected function verificationUrl($notifiable): string
    {
        return URL::temporarySignedRoute(
            $this->routeName,
            Carbon::now()->addMinutes(Config::get('auth.verification.expire', 60)),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ],
        );
    }

    public function urlFor(object $notifiable): string
    {
        return $this->verificationUrl($notifiable);
    }
}
