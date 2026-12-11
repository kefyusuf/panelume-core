<?php

declare(strict_types=1);

namespace Panelume\Panel\Routes;

use Illuminate\Support\Facades\Route;
use Panelume\Http\Controllers\AiController;
use Panelume\Panel\Panel;
use Panelume\Panel\PanelApiRouteRegistrar;
use Panelume\Panel\PanelRouteRegistrar;

final class AiRouteFamily implements RouteFamily
{
    public function prime(PanelApiRouteRegistrar $api): void
    {
        $api->coreAuth('ai', 'generate');
        $api->coreAuth('ai', 'custom');
        $api->coreAuth('ai', 'stream');
    }

    public function register(PanelApiRouteRegistrar $api, Panel $panel, PanelRouteRegistrar $registrar): void
    {
        Route::middleware('throttle:'.config('fastpanel.ai.rate_limit', '10,1'))->group(function () use ($api, $panel, $registrar): void {
            $api->route($registrar, $panel, 'POST', '/api/ai/generate', [AiController::class, 'generate'], 'panel.ai.generate');
            $api->route($registrar, $panel, 'POST', '/api/ai/custom', [AiController::class, 'custom'], 'panel.ai.custom');
            $api->route($registrar, $panel, 'POST', '/api/ai/stream', [AiController::class, 'stream'], 'panel.ai.stream');
        });
    }
}
