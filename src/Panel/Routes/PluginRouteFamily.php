<?php

declare(strict_types=1);

namespace Panelume\Panel\Routes;

use Illuminate\Support\Facades\Route;
use Panelume\Http\Controllers\PluginController;
use Panelume\Panel\Panel;
use Panelume\Panel\PanelApiRouteRegistrar;
use Panelume\Panel\PanelRouteRegistrar;

final class PluginRouteFamily implements RouteFamily
{
    public function prime(PanelApiRouteRegistrar $api): void
    {
        $api->coreAuth('plugins', 'index');
        $api->coreAuth('plugins', 'config-schema');
        $api->coreAuth('plugins', 'lifecycle');
        $api->coreGate('plugins', 'show-config', 'manageFastPanelPlugins');
        $api->coreGate('plugins', 'toggle', 'manageFastPanelPlugins');
        $api->coreGate('plugins', 'store-config', 'manageFastPanelPlugins');
    }

    public function register(PanelApiRouteRegistrar $api, Panel $panel, PanelRouteRegistrar $registrar): void
    {
        $api->route($registrar, $panel, 'GET', '/api/plugins', [PluginController::class, 'index'], 'panel.plugins.index');
        $api->route($registrar, $panel, 'GET', '/api/plugins/{name}/config-schema', [PluginController::class, 'configSchema'], 'panel.plugins.config-schema');
        $api->route($registrar, $panel, 'GET', '/api/plugins/{name}/lifecycle', [PluginController::class, 'lifecycle'], 'panel.plugins.lifecycle');
        Route::middleware('can:manageFastPanelPlugins')->group(function () use ($api, $panel, $registrar): void {
            $api->route($registrar, $panel, 'GET', '/api/plugins/{name}/config', [PluginController::class, 'showConfig'], 'panel.plugins.show-config');
            $api->route($registrar, $panel, 'POST', '/api/plugins/{name}/toggle', [PluginController::class, 'toggle'], 'panel.plugins.toggle');
            $api->route($registrar, $panel, 'POST', '/api/plugins/{name}/config', [PluginController::class, 'storeConfig'], 'panel.plugins.store-config');
        });
    }
}
