<?php

declare(strict_types=1);

namespace Panelume\Panel\Routes;

use Illuminate\Support\Facades\Route;
use Panelume\Http\Controllers\NavigationController;
use Panelume\Http\Controllers\SchemaController;
use Panelume\Panel\Panel;
use Panelume\Panel\PanelApiRouteRegistrar;
use Panelume\Panel\PanelRouteRegistrar;

final class SchemaRouteFamily implements RouteFamily
{
    public function prime(PanelApiRouteRegistrar $api): void
    {
        $api->corePublic('navigation', 'read');
        $api->corePublic('schema', 'read');
    }

    public function register(PanelApiRouteRegistrar $api, Panel $panel, PanelRouteRegistrar $registrar): void
    {
        $api->route($registrar, $panel, 'GET', '/schema/navigation', [NavigationController::class, 'index'], 'panel.navigation.read');

        Route::middleware('fastpanel.cache-schema')->group(function () use ($api, $panel, $registrar): void {
            $api->route($registrar, $panel, 'GET', '/schema/{resource}', [SchemaController::class, 'show'], 'panel.schema.read');
            $api->route($registrar, $panel, 'GET', '/schema/{resource}/table', [SchemaController::class, 'table'], 'panel.schema.read');
            $api->route($registrar, $panel, 'GET', '/schema/{resource}/form', [SchemaController::class, 'form'], 'panel.schema.read');
            $api->route($registrar, $panel, 'GET', '/schema/{resource}/infolist', [SchemaController::class, 'infolist'], 'panel.schema.read');
        });
    }
}
