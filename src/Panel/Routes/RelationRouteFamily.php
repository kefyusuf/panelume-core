<?php

declare(strict_types=1);

namespace Panelume\Panel\Routes;

use Panelume\Http\Controllers\RelationDataController;
use Panelume\Panel\Panel;
use Panelume\Panel\PanelApiRouteRegistrar;
use Panelume\Panel\PanelRouteRegistrar;

final class RelationRouteFamily implements RouteFamily
{
    public function prime(PanelApiRouteRegistrar $api): void
    {
        foreach (['index', 'store', 'update', 'delete'] as $verb) {
            $api->coreResourceGate('relation', $verb, 'manageFastPanelRelations');
        }
    }

    public function register(PanelApiRouteRegistrar $api, Panel $panel, PanelRouteRegistrar $registrar): void
    {
        $api->route($registrar, $panel, 'GET', '/api/{resource}/{id}/relations/{relation}', [RelationDataController::class, 'index'], 'panel.relation.index');
        $api->route($registrar, $panel, 'POST', '/api/{resource}/{id}/relations/{relation}', [RelationDataController::class, 'store'], 'panel.relation.store');
        $api->route($registrar, $panel, 'PATCH', '/api/{resource}/{id}/relations/{relation}/{relId}', [RelationDataController::class, 'update'], 'panel.relation.update');
        $api->route($registrar, $panel, 'DELETE', '/api/{resource}/{id}/relations/{relation}/{relId}', [RelationDataController::class, 'destroy'], 'panel.relation.delete');
    }
}
