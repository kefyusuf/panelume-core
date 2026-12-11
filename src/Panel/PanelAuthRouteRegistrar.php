<?php

declare(strict_types=1);

namespace Panelume\Panel;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Routing\Route as IlluminateRoute;
use Illuminate\Support\Facades\Route;
use Panelume\Access\AccessChannel;
use Panelume\Access\AuthenticationEntryDefinitions;
use Panelume\Access\AuthenticationEntryRegistry;
use Panelume\Access\PanelRouteMetadata;
use Panelume\Http\Controllers\Auth\ConfirmPasswordController;
use Panelume\Http\Controllers\Auth\ForgotPasswordController;
use Panelume\Http\Controllers\Auth\LoginController;
use Panelume\Http\Controllers\Auth\RegisterController;
use Panelume\Http\Controllers\Auth\ResetPasswordController;
use Panelume\Http\Controllers\Auth\VerifyEmailController;
use Panelume\Http\Middleware\ApplyPanelAuth;
use Panelume\Http\Middleware\UsePanelAuthGuard;

class PanelAuthRouteRegistrar
{
    public function __construct(
        private AuthenticationEntryRegistry $entries,
        private AuthenticationEntryDefinitions $definitions,
    ) {}

    public function prime(Panel $panel, PanelRouteRegistrar $registrar): void
    {
        $this->entries->primePanel($panel);

        foreach (['logout', 'verify-email', 'verification-resend', 'password-confirm-form', 'password-confirm'] as $verb) {
            $registrar->coreOperation('auth', $verb, authorizer: static fn (?object $actor): bool => $actor !== null);
        }
    }

    public function register(Panel $panel, PanelRouteRegistrar $registrar): void
    {
        $this->prime($panel, $registrar);
        Route::middleware(['web', UsePanelAuthGuard::class])->prefix($panel->prefix)->group(function () use ($panel, $registrar) {
            $this->name($panel, $this->entry($registrar, $panel, Route::get('login', [LoginController::class, 'showLoginForm']), 'login-form'), 'login', 'fastpanel.login');
            $this->entry($registrar, $panel, Route::post('login', [LoginController::class, 'login']), 'login');
            $this->name($panel, $this->protected($registrar, $panel, Route::post('logout', [LoginController::class, 'logout']), 'logout'), 'logout');

            if ($panel->authRegistrationEnabled()) {
                $this->name($panel, $this->entry($registrar, $panel, Route::get('register', [RegisterController::class, 'showRegistrationForm']), 'register-form'), 'register');
                $this->entry($registrar, $panel, Route::post('register', [RegisterController::class, 'register']), 'register');
            }

            $this->name($panel, $this->entry($registrar, $panel, Route::get('password/reset', [ForgotPasswordController::class, 'showLinkRequestForm']), 'password-request-form'), 'password.request');
            $this->name($panel, $this->entry($registrar, $panel, Route::post('password/email', [ForgotPasswordController::class, 'sendResetLinkEmail']), 'password-email'), 'password.email');
            $this->name($panel, $this->entry($registrar, $panel, Route::get('password/reset/{token}', [ResetPasswordController::class, 'showResetForm']), 'password-reset-form'), 'password.reset');
            $this->name($panel, $this->entry($registrar, $panel, Route::post('password/reset', [ResetPasswordController::class, 'reset']), 'password-reset'), 'password.update');

            $this->name($panel, $this->entry($registrar, $panel, Route::get('email/verify', [VerifyEmailController::class, 'showNotice']), 'verification-notice'), 'verification.notice');
            $this->name($panel, $this->protected($registrar, $panel, Route::get('email/verify/{id}/{hash}', [VerifyEmailController::class, 'verify']), 'verify-email'), 'verification.verify', 'verification.verify');
            $this->name($panel, $this->protected($registrar, $panel, Route::post('email/resend', [VerifyEmailController::class, 'resend']), 'verification-resend'), 'verification.resend');

            $this->name($panel, $this->protected($registrar, $panel, Route::get('password/confirm', [ConfirmPasswordController::class, 'showConfirmForm']), 'password-confirm-form'), 'password.confirm');
            $this->protected($registrar, $panel, Route::post('password/confirm', [ConfirmPasswordController::class, 'confirm']), 'password-confirm');
        });
    }

    private function entry(PanelRouteRegistrar $registrar, Panel $panel, IlluminateRoute $route, string $verb): IlluminateRoute
    {
        $this->definitions->forVerb($verb);
        if (in_array($verb, ['login', 'register', 'password-email', 'password-reset'], true)) {
            $route->middleware($this->throttle($panel, $verb));
        }

        $registrar->attachAccessMetadata(
            $route,
            $panel,
            AccessChannel::WebSession,
            $this->entries->operation($verb),
        );
        $action = $route->getAction();
        $action[PanelRouteMetadata::ENTRY_ACTION_KEY] = true;
        $route->setAction($action);

        return $route;
    }

    private function protected(PanelRouteRegistrar $registrar, Panel $panel, IlluminateRoute $route, string $verb): IlluminateRoute
    {
        $route->middleware(ApplyPanelAuth::class);
        if ($verb === 'password-confirm') {
            $route->middleware($this->throttle($panel, $verb));
        }

        return $registrar->attachAccessMetadata(
            $route,
            $panel,
            AccessChannel::WebSession,
            $registrar->coreOperation('auth', $verb, authorizer: static fn (?object $actor): bool => $actor !== null),
        );
    }

    private function throttle(Panel $panel, string $verb): string
    {
        $attempts = max(1, (int) config("fastpanel.auth.rate_limits.{$verb}", $verb === 'login' ? 10 : 5));
        $prefix = 'fastpanel-auth-'.hash('sha256', $panel->id).'_'.$verb;

        return "throttle:{$attempts},1,{$prefix}";
    }

    private function name(Panel $panel, IlluminateRoute $route, string $suffix, ?string $legacy = null): void
    {
        $route->name("fastpanel.{$panel->id}.{$suffix}");
        Route::getRoutes()->add($route);

        if ($panel->id !== 'admin' || $legacy === null) {
            return;
        }

        $alias = clone $route;
        $action = $alias->getAction();
        $action['as'] = $legacy;
        $alias->setAction($action);
        $alias->setUri($route->uri().'/{_fastpanel_legacy_alias?}');
        Route::getRoutes()->add($alias);
    }

    public static function currentRouteName(string $suffix): string
    {
        return 'fastpanel.'.self::currentPanel()->id.'.'.$suffix;
    }

    public static function currentPanelPrefix(): string
    {
        return '/'.trim(self::currentPanel()->prefix, '/');
    }

    public static function currentPasswordBroker(): string
    {
        $panel = self::currentPanel();
        $guard = $panel->authGuardsFor(AccessChannel::WebSession)[0] ?? null;
        $provider = is_string($guard) ? config("auth.guards.{$guard}.provider") : null;
        $brokers = config('auth.passwords', []);

        $configured = $panel->authConfig['password_broker'] ?? null;
        if (is_string($configured)
            && is_array($brokers)
            && is_array($brokers[$configured] ?? null)
            && ($brokers[$configured]['provider'] ?? null) === $provider) {
            return $configured;
        }

        if (! is_string($provider) || ! is_array($brokers)) {
            throw new PanelConfigurationException("Panel [{$panel->id}] cannot resolve a password broker from its session guard.");
        }

        foreach ($brokers as $name => $configuration) {
            if (is_string($name)
                && is_array($configuration)
                && ($configuration['provider'] ?? null) === $provider) {
                return $name;
            }
        }

        throw new PanelConfigurationException("Panel [{$panel->id}] has no password broker for provider [{$provider}].");
    }

    public static function currentPanelId(): string
    {
        return self::currentPanel()->id;
    }

    /** @return class-string<Authenticatable> */
    public static function currentUserModel(): string
    {
        $panel = self::currentPanel();
        $guard = $panel->authGuardsFor(AccessChannel::WebSession)[0] ?? null;
        $provider = is_string($guard) ? config("auth.guards.{$guard}.provider") : null;
        $model = is_string($provider) ? config("auth.providers.{$provider}.model") : null;

        if (! is_string($model)
            || ! class_exists($model)
            || ! is_subclass_of($model, Authenticatable::class)) {
            throw new PanelConfigurationException("Panel [{$panel->id}] session guard does not resolve a valid authenticatable user model.");
        }

        return $model;
    }

    private static function currentPanel(): Panel
    {
        /** @var mixed $route */
        $route = request()->route();
        if (! is_object($route) || ! method_exists($route, 'getAction')) {
            throw new PanelConfigurationException('Bundled auth routing requires an active Laravel route.');
        }

        $metadata = $route->getAction(PanelRouteMetadata::ACTION_KEY);
        $panelId = is_array($metadata) && is_string($metadata['panel_id'] ?? null)
            ? $metadata['panel_id']
            : null;
        $panel = $panelId === null ? null : app(PanelRegistry::class)->findById($panelId);

        if ($panel === null) {
            throw new PanelConfigurationException('Bundled auth routing requires trusted panel metadata.');
        }

        return $panel;
    }
}
