<?php

declare(strict_types=1);

namespace Panelume\Access;

use Panelume\Http\Controllers\Auth\ForgotPasswordController;
use Panelume\Http\Controllers\Auth\LoginController;
use Panelume\Http\Controllers\Auth\RegisterController;
use Panelume\Http\Controllers\Auth\ResetPasswordController;
use Panelume\Http\Controllers\Auth\VerifyEmailController;

final readonly class AuthenticationEntryDefinitions
{
    /** @return list<array{method: string, uri: string, controller: array{class-string, string}, verb: string}> */
    public function all(): array
    {
        return [
            ['method' => 'GET', 'uri' => 'login', 'controller' => [LoginController::class, 'showLoginForm'], 'verb' => 'login-form'],
            ['method' => 'POST', 'uri' => 'login', 'controller' => [LoginController::class, 'login'], 'verb' => 'login'],
            ['method' => 'GET', 'uri' => 'register', 'controller' => [RegisterController::class, 'showRegistrationForm'], 'verb' => 'register-form'],
            ['method' => 'POST', 'uri' => 'register', 'controller' => [RegisterController::class, 'register'], 'verb' => 'register'],
            ['method' => 'GET', 'uri' => 'password/reset', 'controller' => [ForgotPasswordController::class, 'showLinkRequestForm'], 'verb' => 'password-request-form'],
            ['method' => 'POST', 'uri' => 'password/email', 'controller' => [ForgotPasswordController::class, 'sendResetLinkEmail'], 'verb' => 'password-email'],
            ['method' => 'GET', 'uri' => 'password/reset/{token}', 'controller' => [ResetPasswordController::class, 'showResetForm'], 'verb' => 'password-reset-form'],
            ['method' => 'POST', 'uri' => 'password/reset', 'controller' => [ResetPasswordController::class, 'reset'], 'verb' => 'password-reset'],
            ['method' => 'GET', 'uri' => 'email/verify', 'controller' => [VerifyEmailController::class, 'showNotice'], 'verb' => 'verification-notice'],
        ];
    }

    /** @return array{method: string, uri: string, controller: array{class-string, string}, verb: string} */
    public function forVerb(string $verb): array
    {
        foreach ($this->all() as $definition) {
            if ($definition['verb'] === $verb) {
                return $definition;
            }
        }

        throw new \InvalidArgumentException("Unknown bundled authentication entry verb [{$verb}].");
    }
}
