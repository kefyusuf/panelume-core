<?php

declare(strict_types=1);

namespace Panelume\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Lang;

final class PanelResetPassword extends ResetPassword
{
    public function __construct(
        string $token,
        public readonly string $panelId,
        public readonly string $routeName,
        public readonly string $brokerName,
    ) {
        parent::__construct($token);
    }

    protected function resetUrl($notifiable): string
    {
        return url(route($this->routeName, [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));
    }

    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject(Lang::get('Reset your password'))
            ->line(Lang::get('You are receiving this email because we received a password reset request for your account.'))
            ->action(Lang::get('Reset Password'), $url)
            ->line(Lang::get('This password reset link will expire in :count minutes.', [
                'count' => config("auth.passwords.{$this->brokerName}.expire"),
            ]))
            ->line(Lang::get('If you did not request a password reset, no further action is required.'));
    }
}
