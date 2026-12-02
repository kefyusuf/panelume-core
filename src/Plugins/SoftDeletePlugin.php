<?php

declare(strict_types=1);

namespace Panelume\Plugins;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;
use Panelume\Panel\Panel;
use Panelume\Panel\PanelFactory;
use Panelume\Panel\PanelRegistry;
use Panelume\Panel\PanelRouteRegistrar;
use Panelume\Resources\NestedResourceContextResolver;
use Panelume\Resources\Resource;
use Panelume\Resources\ResourceRegistry;
use Panelume\Tables\Filters\TrashedFilter;
use Panelume\Tenancy\TenantQueryScope;

class SoftDeletePlugin extends BasePlugin
{
    private TenantQueryScope $tenantScope;

    public function boot(Kernel $kernel): void
    {
        $this->tenantScope = app(TenantQueryScope::class);

        foreach ($this->panels() as $panel) {
            $this->registerPanelRoutes($panel);
        }
    }

    private function registerPanelRoutes(Panel $panel): void
    {
        $registrar = app(PanelRouteRegistrar::class);

        Route::middleware($registrar->protectedMiddleware($panel))
            ->prefix($panel->prefix)
            ->group(function () use ($panel, $registrar) {
                $this->registerFlatRoutes($panel, $registrar);
                $this->registerNestedRoutes($panel, $registrar);
            });
    }

    private function registerFlatRoutes(Panel $panel, PanelRouteRegistrar $registrar): void
    {
        $restore = Route::post('/api/{resource}/{id}/restore', function (string $resource, int $id) {
            return $this->restoreRecord($resource, $id);
        });
        $registrar->attachAccessMetadata(
            $restore,
            $panel,
            $registrar->channel($panel),
            $registrar->coreOperation('soft-delete', 'restore', authorizer: static fn (?object $actor): bool => $actor !== null),
        );

        $forceDelete = Route::post('/api/{resource}/{id}/force-delete', function (string $resource, int $id) {
            return $this->forceDeleteRecord($resource, $id);
        });
        $registrar->attachAccessMetadata(
            $forceDelete,
            $panel,
            $registrar->channel($panel),
            $registrar->coreOperation('soft-delete', 'force-delete', authorizer: static fn (?object $actor): bool => $actor !== null),
        );

        $bulkRestore = Route::post('/api/{resource}/bulk-restore', function (string $resource) {
            return $this->bulkRestore($resource);
        });
        $registrar->attachAccessMetadata(
            $bulkRestore,
            $panel,
            $registrar->channel($panel),
            $registrar->coreOperation('soft-delete', 'bulk-restore', authorizer: static fn (?object $actor): bool => $actor !== null),
        );

        $bulkForceDelete = Route::post('/api/{resource}/bulk-force-delete', function (string $resource) {
            return $this->bulkForceDelete($resource);
        });
        $registrar->attachAccessMetadata(
            $bulkForceDelete,
            $panel,
            $registrar->channel($panel),
            $registrar->coreOperation('soft-delete', 'bulk-force-delete', authorizer: static fn (?object $actor): bool => $actor !== null),
        );
    }

    /** Phase 13 — soft-delete under nested parent path. */
    private function registerNestedRoutes(Panel $panel, PanelRouteRegistrar $registrar): void
    {
        $restore = Route::post('/api/{parent}/{parentId}/{resource}/{id}/restore', function (string $parent, int $parentId, string $resource, int $id) {
            return $this->restoreRecord($resource, $id, $parent, $parentId);
        })->whereNumber('id')->whereNumber('parentId');
        $registrar->attachAccessMetadata(
            $restore,
            $panel,
            $registrar->channel($panel),
            $registrar->coreOperation('soft-delete', 'restore', authorizer: static fn (?object $actor): bool => $actor !== null),
        );

        $forceDelete = Route::post('/api/{parent}/{parentId}/{resource}/{id}/force-delete', function (string $parent, int $parentId, string $resource, int $id) {
            return $this->forceDeleteRecord($resource, $id, $parent, $parentId);
        })->whereNumber('id')->whereNumber('parentId');
        $registrar->attachAccessMetadata(
            $forceDelete,
            $panel,
            $registrar->channel($panel),
            $registrar->coreOperation('soft-delete', 'force-delete', authorizer: static fn (?object $actor): bool => $actor !== null),
        );
    }

    private function restoreRecord(string $resource, int $id, ?string $parent = null, ?int $parentId = null): JsonResponse
    {
        $record = $this->findTrashed($resource, $id, $parent, $parentId);
        $record->restore();

        return response()->json(['success' => true, 'message' => 'Record restored.']);
    }

    private function forceDeleteRecord(string $resource, int $id, ?string $parent = null, ?int $parentId = null): JsonResponse
    {
        $record = $this->findTrashed($resource, $id, $parent, $parentId);
        $record->forceDelete();

        return response()->json(['success' => true, 'message' => 'Record permanently deleted.']);
    }

    private function bulkRestore(string $resource): JsonResponse
    {
        $ids = $this->normalizeIds();
        $query = $this->trashedQuery($resource)->whereIn('id', $ids);
        $count = method_exists($query, 'restore') ? $query->restore() : 0;

        return response()->json(['success' => true, 'restored' => $count]);
    }

    private function bulkForceDelete(string $resource): JsonResponse
    {
        $ids = $this->normalizeIds();
        $query = $this->trashedQuery($resource)->whereIn('id', $ids);
        $count = $query->forceDelete();

        return response()->json(['success' => true, 'deleted' => $count]);
    }

    private function normalizeIds(): array
    {
        $ids = request('ids', []);

        if (empty($ids) || ! is_array($ids)) {
            abort(422, 'No record IDs provided.');
        }

        return $ids;
    }

    private function resolveResource(string $slug): Resource
    {
        $found = app(ResourceRegistry::class)->findBySlug($slug);
        if (! $found) {
            abort(404);
        }

        $modelClass = $found->model();

        if (! class_exists($modelClass) || ! in_array(SoftDeletes::class, class_uses_recursive($modelClass))) {
            abort(400, 'Model does not use SoftDeletes.');
        }

        return $found;
    }

    private function findTrashed(string $resource, int $id, ?string $parent, ?int $parentId): mixed
    {
        $found = $this->resolveResource($resource);

        if ($parent !== null && $parentId !== null) {
            $nested = $found->getNested();
            if ($nested === null) {
                abort(404);
            }
            $context = app(NestedResourceContextResolver::class)->resolve($parent, $parentId, $resource);
            $query = $found->model()::withTrashed();
            $this->tenantScope->apply($found, $query);
            app(NestedResourceContextResolver::class)->applyParentScope($context, $query);
            $record = $query->find($id);
        } else {
            $record = $this->trashedQuery($resource)->find($id);
        }

        if ($record === null) {
            abort(404);
        }

        return $record;
    }

    private function trashedQuery(string $resource): Builder
    {
        $found = $this->resolveResource($resource);
        $query = $found->model()::withTrashed();

        return $this->tenantScope->apply($found, $query);
    }

    public function modifySchema(array $schema, string $resourceSlug): array
    {
        $resource = app(ResourceRegistry::class)->findBySlug($resourceSlug);
        if (!$resource) {
            return $schema;
        }

        $modelClass = $resource->model();

        if (!class_exists($modelClass) || !in_array(SoftDeletes::class, class_uses_recursive($modelClass))) {
            return $schema;
        }

        if (isset($schema['filters'])) {
            $hasTrashedFilter = false;
            foreach ($schema['filters'] as $filter) {
                if (($filter['type'] ?? '') === 'trashed') {
                    $hasTrashedFilter = true;
                    break;
                }
            }
            if (!$hasTrashedFilter) {
                $trashedFilter = new TrashedFilter('trashed');
                $trashedFilter->label('Trashed');
                $trashedFilter->activeLabel('Active');
                $trashedFilter->trashedLabel('Trashed');
                $trashedFilter->allLabel('All');
                $schema['filters'][] = $trashedFilter->toSchema();
            }
        }

        if (isset($schema['actions'])) {
            $hasRestore = false;
            $hasForceDelete = false;
            foreach ($schema['actions'] as $action) {
                $name = $action['name'] ?? '';
                if ($name === 'restore') {
                    $hasRestore = true;
                }
                if ($name === 'force_delete') {
                    $hasForceDelete = true;
                }
            }

            if (!$hasRestore) {
                $schema['actions'][] = [
                    'name' => 'restore',
                    'label' => 'Restore',
                    'icon' => 'refresh',
                    'danger' => false,
                    'requiresConfirmation' => true,
                    'confirm' => 'Restore this record? All data will be recovered.',
                    'executionMode' => 'pessimistic',
                    'bulk' => true,
                    'authorized' => true,
                    // Phase 13 — render only on trashed rows.
                    'onlyWhenTrashed' => true,
                    'softDeleteEndpoint' => 'restore',
                ];
            }

            if (!$hasForceDelete) {
                $schema['actions'][] = [
                    'name' => 'force_delete',
                    'label' => 'Force Delete',
                    'icon' => 'trash',
                    'danger' => true,
                    'requiresConfirmation' => true,
                    'confirm' => 'Permanently delete this record? This action cannot be undone.',
                    'executionMode' => 'pessimistic',
                    'bulk' => true,
                    'authorized' => true,
                    'onlyWhenTrashed' => true,
                    'softDeleteEndpoint' => 'force-delete',
                ];
            }
        }

        return $schema;
    }

    public function name(): string
    {
        return 'soft-delete';
    }

    public function version(): string
    {
        return '2.1.0';
    }

    public function description(): string
    {
        return 'Auto-detects SoftDeletes models, injects TrashedFilter and restore/force-delete actions with tenant-scoped API routes (flat + nested).';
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
