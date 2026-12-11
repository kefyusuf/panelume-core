<?php

declare(strict_types=1);

namespace Panelume\Panel\Routes;

use Panelume\Http\Controllers\ColumnPreferenceController;
use Panelume\Http\Controllers\DashboardController;
use Panelume\Http\Controllers\OpenApiController;
use Panelume\Http\Controllers\PanelConfigController;
use Panelume\Panel\Panel;
use Panelume\Panel\PanelApiRouteRegistrar;
use Panelume\Panel\PanelRouteRegistrar;

final class PanelSurfaceRouteFamily implements RouteFamily
{
    public function prime(PanelApiRouteRegistrar $api): void
    {
        $api->corePublic('panel-config', 'read');
        $api->coreAuth('dashboard', 'read');
        $api->coreAuth('dashboard', 'update-layout');
        $api->coreAuth('openapi', 'read');
        $api->coreAuth('preferences', 'index');
        $api->coreAuth('preferences', 'store');
    }

    public function register(PanelApiRouteRegistrar $api, Panel $panel, PanelRouteRegistrar $registrar): void
    {
        $api->route($registrar, $panel, 'GET', '/panel/config', [PanelConfigController::class, 'show'], 'panel.panel-config.read');
        $api->route($registrar, $panel, 'GET', '/api/dashboard', [DashboardController::class, 'index'], 'panel.dashboard.read');
        $api->route($registrar, $panel, 'PUT', '/api/dashboard/layout', [DashboardController::class, 'storeLayout'], 'panel.dashboard.update-layout');
        $api->route($registrar, $panel, 'GET', '/api/openapi.json', [OpenApiController::class, 'json'], 'panel.openapi.read');
        $api->route($registrar, $panel, 'GET', '/api/preferences/columns', [ColumnPreferenceController::class, 'index'], 'panel.preferences.index');
        $api->route($registrar, $panel, 'POST', '/api/preferences/columns', [ColumnPreferenceController::class, 'store'], 'panel.preferences.store');
    }
}
