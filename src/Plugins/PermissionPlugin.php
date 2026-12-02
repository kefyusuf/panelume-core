<?php

declare(strict_types=1);

namespace Panelume\Plugins;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Panelume\Http\Controllers\Permission\PermissionAssignmentController;
use Panelume\Http\Controllers\Permission\PermissionController;
use Panelume\Http\Controllers\Permission\RoleController;
use Panelume\Http\Controllers\Permission\UserRoleController;
use Panelume\Panel\Panel;
use Panelume\Panel\PanelFactory;
use Panelume\Panel\PanelRegistry;
use Panelume\Panel\PanelRouteRegistrar;
use Spatie\Permission\PermissionServiceProvider;

class PermissionPlugin extends BasePlugin
{
    public function name(): string
    {
        return 'permission-manager';
    }

    public function version(): string
    {
        return '1.0.0';
    }

    public function description(): string
    {
        return 'Role & permission management with Spatie Permission integration.';
    }

    public function boot(Kernel $kernel): void
    {
        if (!class_exists(PermissionServiceProvider::class)) {
            return;
        }

        foreach ($this->panels() as $panel) {
            $this->registerPanelRoutes($panel);
        }
    }

    private function registerPanelRoutes(Panel $panel): void
    {
        $managePermissions = static fn (?object $actor): bool => $actor instanceof Authenticatable
            && Gate::has('manageFastPanelPermissions')
            && Gate::forUser($actor)->allows('manageFastPanelPermissions');

        $routes = [];

        if (!$panel->isHeadless()) {
            $routes[] = ['GET', '/permissions', static fn () => view('fastpanel::permissions'), 'view', $managePermissions];
        }

        foreach ([
            ['GET', '/api/permissions/roles', [RoleController::class, 'index'], 'roles-index'],
            ['POST', '/api/permissions/roles', [RoleController::class, 'store'], 'roles-store'],
            ['GET', '/api/permissions/roles/{id}', [RoleController::class, 'show'], 'roles-show'],
            ['PUT', '/api/permissions/roles/{id}', [RoleController::class, 'update'], 'roles-update'],
            ['DELETE', '/api/permissions/roles/{id}', [RoleController::class, 'destroy'], 'roles-delete'],
            ['GET', '/api/permissions/list', [PermissionController::class, 'index'], 'list'],
            ['POST', '/api/permissions/sync', [PermissionController::class, 'sync'], 'sync'],
            ['GET', '/api/permissions/roles/{role}/permissions', [PermissionAssignmentController::class, 'index'], 'role-permissions-index'],
            ['PUT', '/api/permissions/roles/{role}/permissions', [PermissionAssignmentController::class, 'sync'], 'role-permissions-sync'],
            ['GET', '/api/permissions/users/{user}/roles', [UserRoleController::class, 'index'], 'user-roles-index'],
            ['POST', '/api/permissions/users/{user}/roles', [UserRoleController::class, 'sync'], 'user-roles-sync'],
            ['GET', '/api/permissions/users/{user}/permissions', [UserRoleController::class, 'effectivePermissions'], 'user-permissions'],
        ] as [$method, $uri, $action, $verb]) {
            $routes[] = [$method, $uri, $action, $verb, $managePermissions];
        }

        app(PanelRouteRegistrar::class)->pluginRoutes($panel, 'permissions', $routes);
    }

    public function modifyAction(array $actionSchema, string $resourceSlug): array
    {
        if (!class_exists(PermissionServiceProvider::class)) {
            return $actionSchema;
        }

        $user = Auth::user();
        if (!$user || !method_exists($user, 'hasPermissionTo')) {
            return $actionSchema;
        }

        $permissionName = "{$resourceSlug}.{$actionSchema['name']}";

        if (!$user->hasPermissionTo($permissionName)) {
            $actionSchema['authorized'] = false;
            $actionSchema['reason'] = "Permission '{$permissionName}' required.";
        }

        return $actionSchema;
    }

    public function modifySchema(array $schema, string $resourceSlug): array
    {
        return $schema;
    }

    public function modifyQuery(Builder $query, string $resourceSlug): Builder
    {
        return $query;
    }

    public function navigationItems(): array
    {
        if (!class_exists(PermissionServiceProvider::class)) {
            return [];
        }

        $items = [];
        $panels = $this->panels();

        foreach ($panels as $panel) {
            $prefix = trim($panel->prefix, '/');
            $items[] = [
                'label' => 'Permissions'.(count($panels) > 1 ? " ({$panel->id})" : ''),
                'slug' => "permissions-{$panel->id}",
                'url' => '/'.$prefix.'/permissions',
                'group' => 'Settings',
            ];
        }

        return $items;
    }

    private function panels(): array
    {
        $panelRegistry = app(PanelRegistry::class);
        $panels = $panelRegistry->all();

        if ($panels !== []) {
            return $panels;
        }

        return app(PanelFactory::class)->fromApplicationConfig();
    }
}
