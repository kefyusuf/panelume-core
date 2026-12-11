<?php

declare(strict_types=1);

namespace Panelume\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthManager;
use Illuminate\Contracts\Auth\Factory;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\Request;
use Panelume\Access\AccessChannel;
use Panelume\Panel\PanelConfigurationException;
use Panelume\Panel\PanelRouteContextResolver;

final readonly class UsePanelAuthGuard
{
    public function __construct(private PanelRouteContextResolver $routes) {}

    public function handle(Request $request, Closure $next): mixed
    {
        $metadata = $this->routes->resolveMetadata($request);
        $panel = $this->routes->resolveTrusted($request);

        if ($metadata === null || $panel === null || $metadata->channel !== AccessChannel::WebSession) {
            throw new PanelConfigurationException('Bundled auth routes require trusted web panel metadata.');
        }

        $guardName = $panel->authGuardsFor(AccessChannel::WebSession)[0] ?? null;
        if (! is_string($guardName) || $guardName === '') {
            throw new PanelConfigurationException("Panel [{$panel->id}] requires one session guard for bundled auth routes.");
        }

        /** @var Factory|Guard $auth */
        $auth = auth();
        if (! $auth instanceof AuthManager || ! $auth->guard($guardName) instanceof StatefulGuard) {
            throw new PanelConfigurationException("Panel [{$panel->id}] bundled auth guard [{$guardName}] must be stateful.");
        }

        $previousDriver = $auth->getDefaultDriver();
        $previousResolver = $auth->userResolver();
        $auth->shouldUse($guardName);

        try {
            return $next($request);
        } finally {
            $auth->setDefaultDriver($previousDriver);
            $auth->resolveUsersUsing($previousResolver);
        }
    }
}
