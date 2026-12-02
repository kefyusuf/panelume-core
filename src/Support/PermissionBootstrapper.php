<?php

declare(strict_types=1);

namespace Panelume\Support;

use Illuminate\Support\Facades\Gate;
use Panelume\Panel\Panel;
use Panelume\Panel\PanelRegistry;
use Panelume\Panel\PanelRouteContextResolver;
use Panelume\Resources\Resource;
use Panelume\Resources\ResourceRegistry;
use Panelume\Services\PermissionService;
use Spatie\Permission\PermissionServiceProvider;

class PermissionBootstrapper
{
    public function __construct(
        private ResourceRegistry $resourceRegistry,
        private ?PanelRegistry $panelRegistry = null,
        private ?PanelRouteContextResolver $panelRouteContextResolver = null,
    ) {
        $this->panelRegistry ??= app()->bound(PanelRegistry::class)
            ? app(PanelRegistry::class)
            : null;
        $this->panelRouteContextResolver ??= app()->bound(PanelRouteContextResolver::class)
            ? app(PanelRouteContextResolver::class)
            : null;
    }

    public function boot(): void
    {
        if (!class_exists(PermissionServiceProvider::class)) {
            return;
        }

        $this->registerGateHooks();

        if (config('fastpanel.permissions.auto_create', true)) {
            $this->registerAutoCreateHook();
        }
    }

    private function registerGateHooks(): void
    {
        $superAdminRole = config('fastpanel.permissions.super_admin_role', 'Super Admin');

        Gate::before(function ($user, $ability, $arguments) use ($superAdminRole) {
            if (!method_exists($user, 'hasPermissionTo')) {
                return null;
            }

            if (method_exists($user, 'hasRole') && $user->hasRole($superAdminRole)) {
                return true;
            }

            $model = $arguments[0] ?? null;
            $panel = $this->resolvePanelFromTrustedRoute();

            if (is_string($model) && class_exists($model)) {
                $permissionName = $this->resolvePermissionName($model, $ability, $panel);
                if ($permissionName !== null && $user->hasPermissionTo($permissionName)) {
                    return true;
                }
            }

            if (is_object($model) && method_exists($model, 'getMorphClass')) {
                $permissionName = $this->resolvePermissionName(get_class($model), $ability, $panel);
                if ($permissionName !== null && $user->hasPermissionTo($permissionName)) {
                    return true;
                }
            }

            return null;
        });
    }

    private function registerAutoCreateHook(): void
    {
        $this->resourceRegistry->onRegister(function (Resource $resource) {
            try {
                app(PermissionService::class)->createForResource($resource);
            } catch (\Throwable) {
                return;
            }
        });
    }

    private function resolvePanelFromTrustedRoute(): ?Panel
    {
        if ($this->panelRegistry === null || $this->panelRouteContextResolver === null) {
            return null;
        }

        if (! app()->bound('request')) {
            return null;
        }

        return $this->panelRouteContextResolver->resolveTrusted(request());
    }

    private function resolvePermissionName(string $modelClass, string $ability, ?Panel $panel = null): ?string
    {
        foreach ($this->resourceRegistry->all() as $resource) {
            if ($resource->model() === $modelClass) {
                $prefix = $panel ? $panel->id : 'fastpanel';

                return "{$prefix}.{$resource->slug()}.{$ability}";
            }
        }

        return null;
    }
}
