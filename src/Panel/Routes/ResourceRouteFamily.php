<?php

declare(strict_types=1);

namespace Panelume\Panel\Routes;

use Panelume\Http\Controllers\ConflictController;
use Panelume\Http\Controllers\DependentFormOptionsController;
use Panelume\Http\Controllers\InlineUpdateController;
use Panelume\Http\Controllers\RelatedResourceController;
use Panelume\Http\Controllers\ResourceActionController;
use Panelume\Http\Controllers\ResourceBulkDeleteController;
use Panelume\Http\Controllers\ResourceDataController;
use Panelume\Panel\Panel;
use Panelume\Panel\PanelApiRouteRegistrar;
use Panelume\Panel\PanelRouteRegistrar;

/**
 * Resource CRUD, nested resource, actions, bulk-delete, conflict, related search,
 * and inline update. Nested routes must stay last so literal 3-segment paths
 * (export, bulk-actions) keep precedence.
 */
final class ResourceRouteFamily implements RouteFamily
{
    public function prime(PanelApiRouteRegistrar $api): void
    {
        $api->coreResource('conflict', 'check', 'view');
        $api->coreResource('related', 'search', 'viewAny');
        $api->coreResource('resource', 'inline-update', 'update');
        $api->coreResource('resource', 'create-form-options', 'create');
        $api->coreResource('resource', 'edit-form-options', 'update');
        foreach (['index' => 'viewAny', 'show' => 'view', 'store' => 'create', 'update' => 'update', 'delete' => 'delete'] as $verb => $ability) {
            $api->coreResource('resource', $verb, $ability);
        }
        $api->coreResourceGate('action', 'execute', 'executeFastPanelActions');
        $api->coreResourceGate('action', 'prepare', 'executeFastPanelActions');
        $api->coreResourceGate('action', 'bulk', 'executeFastPanelActions');
    }

    public function register(PanelApiRouteRegistrar $api, Panel $panel, PanelRouteRegistrar $registrar): void
    {
        $api->route($registrar, $panel, 'GET', '/api/{resource}/{id}/conflict', [ConflictController::class, 'check'], 'panel.conflict.check');
        $api->route($registrar, $panel, 'GET', '/api/related/{resource}', [RelatedResourceController::class, 'search'], 'panel.related.search');

        $api->route($registrar, $panel, 'POST', '/api/{resource}/form-options', [DependentFormOptionsController::class, 'create'], 'panel.resource.create-form-options');
        $api->route($registrar, $panel, 'POST', '/api/{resource}/{id}/form/options', [DependentFormOptionsController::class, 'edit'], 'panel.resource.edit-form-options');
        $api->route($registrar, $panel, 'PATCH', '/api/{resource}/{id}/field', InlineUpdateController::class, 'panel.resource.inline-update');
        $api->route($registrar, $panel, 'GET', '/api/{resource}', [ResourceDataController::class, 'index'], 'panel.resource.index');
        // Fixed plugin paths such as permission listings take precedence over generic record reads.
        $api->route($registrar, $panel, 'GET', '/api/{resource}/{id}', [ResourceDataController::class, 'show'], 'panel.resource.show')->fallback();
        $api->route($registrar, $panel, 'POST', '/api/{resource}', [ResourceDataController::class, 'store'], 'panel.resource.store');
        $api->route($registrar, $panel, 'PATCH', '/api/{resource}/{id}', [ResourceDataController::class, 'update'], 'panel.resource.update');
        $api->route($registrar, $panel, 'DELETE', '/api/{resource}/{id}', [ResourceDataController::class, 'destroy'], 'panel.resource.delete');
        $api->route($registrar, $panel, 'POST', '/api/{resource}/{id}/actions/{action}', [ResourceActionController::class, 'execute'], 'panel.action.execute');
        $api->route($registrar, $panel, 'GET', '/api/{resource}/{id}/actions/{action}', [ResourceActionController::class, 'prepare'], 'panel.action.prepare');
        $api->route($registrar, $panel, 'POST', '/api/{resource}/bulk-actions/{action}', [ResourceActionController::class, 'bulk'], 'panel.action.bulk');

        // Nested routes follow literal paths so the fixed operation names keep precedence.
        $api->route($registrar, $panel, 'GET', '/api/{parent}/{parentId}/{resource}', [ResourceDataController::class, 'nestedIndex'], 'panel.resource.index')->fallback();
        $api->route($registrar, $panel, 'POST', '/api/{parent}/{parentId}/{resource}', [ResourceDataController::class, 'nestedStore'], 'panel.resource.store')->fallback();
        $api->route($registrar, $panel, 'POST', '/api/{parent}/{parentId}/{resource}/bulk-delete', [ResourceBulkDeleteController::class, 'destroy'], 'panel.resource.bulk-delete')->whereNumber('parentId');
        $api->route($registrar, $panel, 'POST', '/api/{parent}/{parentId}/{resource}/bulk-actions/{action}', [ResourceActionController::class, 'bulk'], 'panel.action.bulk')->whereNumber('parentId');
        $api->route($registrar, $panel, 'GET', '/api/{parent}/{parentId}/{resource}/{id}', [ResourceDataController::class, 'nestedShow'], 'panel.resource.show')->fallback();
        $api->route($registrar, $panel, 'PATCH', '/api/{parent}/{parentId}/{resource}/{id}', [ResourceDataController::class, 'nestedUpdate'], 'panel.resource.update')->fallback();
        $api->route($registrar, $panel, 'DELETE', '/api/{parent}/{parentId}/{resource}/{id}', [ResourceDataController::class, 'nestedDestroy'], 'panel.resource.delete')->fallback();
        $api->route($registrar, $panel, 'POST', '/api/{parent}/{parentId}/{resource}/{id}/actions/{action}', [ResourceActionController::class, 'execute'], 'panel.action.execute')->whereNumber('id')->whereNumber('parentId');
        $api->route($registrar, $panel, 'GET', '/api/{parent}/{parentId}/{resource}/{id}/actions/{action}', [ResourceActionController::class, 'prepare'], 'panel.action.prepare')->whereNumber('id')->whereNumber('parentId');
        $api->route($registrar, $panel, 'PATCH', '/api/{parent}/{parentId}/{resource}/{id}/field', InlineUpdateController::class, 'panel.resource.inline-update')->whereNumber('id')->whereNumber('parentId');
    }
}
