<?php

declare(strict_types=1);

namespace Panelume\Services;

use Illuminate\Database\Eloquent\SoftDeletes;
use Panelume\Panel\Panel;
use Panelume\Resources\Resource;
use Panelume\Resources\ResourceRegistry;
use Spatie\Permission\Models\Permission;

class PermissionService
{
    public function __construct(
        private ResourceRegistry $registry
    ) {}

    /**
     * Create permissions for all registered resources (or specific slugs).
     */
    public function syncPermissions(?array $resourceSlugs = null, ?Panel $panel = null): array
    {
        $resources = $resourceSlugs
            ? array_filter(array_map(fn ($slug) => $this->registry->findBySlug($slug), $resourceSlugs))
            : $this->registry->all();

        $created = [];
        foreach ($resources as $resource) {
            $created = array_merge($created, $this->createForResource($resource, $panel));
        }

        return $created;
    }

    /**
     * Create standard CRUD permissions for a resource.
     * Adds restore/force_delete if the model uses SoftDeletes.
     */
    public function createForResource(Resource $resource, ?Panel $panel = null): array
    {
        $actions = ['view_any', 'view', 'create', 'update', 'delete'];
        $modelClass = $resource->model();

        if (class_exists($modelClass) && in_array(SoftDeletes::class, class_uses_recursive($modelClass))) {
            $actions = array_merge($actions, ['restore', 'force_delete']);
        }

        $prefix = $this->panelPrefix($panel);
        $created = [];
        foreach ($actions as $action) {
            $perm = Permission::findOrCreate("{$prefix}.{$resource->slug()}.{$action}", config('fastpanel.permissions.guard', 'web'));
            $created[] = $perm->name;
        }

        return $created;
    }

    /**
     * Get permission names that would be created for a resource.
     */
    public function getPermissionNamesForResource(Resource $resource, ?Panel $panel = null): array
    {
        $actions = ['view_any', 'view', 'create', 'update', 'delete'];
        $modelClass = $resource->model();

        if (class_exists($modelClass) && in_array(SoftDeletes::class, class_uses_recursive($modelClass))) {
            $actions = array_merge($actions, ['restore', 'force_delete']);
        }

        $prefix = $this->panelPrefix($panel);

        return array_map(fn ($action) => "{$prefix}.{$resource->slug()}.{$action}", $actions);
    }

    private function panelPrefix(?Panel $panel): string
    {
        return $panel ? $panel->id : 'fastpanel';
    }

    /**
     * Expose the registry for commands that need it (e.g., --clean).
     */
    public function getRegistry(): ResourceRegistry
    {
        return $this->registry;
    }
}
