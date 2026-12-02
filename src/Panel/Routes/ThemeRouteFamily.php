<?php

declare(strict_types=1);

namespace Panelume\Panel\Routes;

use Illuminate\Support\Facades\Route;
use Panelume\Http\Controllers\ThemeController;
use Panelume\Panel\Panel;
use Panelume\Panel\PanelApiRouteRegistrar;
use Panelume\Panel\PanelRouteRegistrar;

final class ThemeRouteFamily implements RouteFamily
{
    public function prime(PanelApiRouteRegistrar $api): void
    {
        foreach (['index', 'show', 'export'] as $verb) {
            $api->coreAuth('themes', $verb);
        }

        foreach (['store', 'update', 'delete', 'apply', 'import'] as $verb) {
            $api->coreGate('themes', $verb, 'manageFastPanelThemes');
        }
    }

    public function register(PanelApiRouteRegistrar $api, Panel $panel, PanelRouteRegistrar $registrar): void
    {
        $api->route($registrar, $panel, 'GET', '/api/themes', [ThemeController::class, 'index'], 'panel.themes.index');
        $api->route($registrar, $panel, 'GET', '/api/themes/{id}', [ThemeController::class, 'show'], 'panel.themes.show')->where('id', '[0-9]+');
        $api->route($registrar, $panel, 'GET', '/api/themes/{id}/export', [ThemeController::class, 'export'], 'panel.themes.export')->where('id', '[0-9]+');

        Route::middleware('can:manageFastPanelThemes')->group(function () use ($api, $panel, $registrar): void {
            $api->route($registrar, $panel, 'POST', '/api/themes', [ThemeController::class, 'store'], 'panel.themes.store');
            $api->route($registrar, $panel, 'PUT', '/api/themes/{id}', [ThemeController::class, 'update'], 'panel.themes.update')->where('id', '[0-9]+');
            $api->route($registrar, $panel, 'DELETE', '/api/themes/{id}', [ThemeController::class, 'destroy'], 'panel.themes.delete')->where('id', '[0-9]+');
            $api->route($registrar, $panel, 'POST', '/api/themes/{id}/apply', [ThemeController::class, 'apply'], 'panel.themes.apply')->where('id', '[0-9]+');
            $api->route($registrar, $panel, 'POST', '/api/themes/import', [ThemeController::class, 'import'], 'panel.themes.import');
        });
    }
}
