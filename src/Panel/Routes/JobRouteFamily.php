<?php

declare(strict_types=1);

namespace Panelume\Panel\Routes;

use Panelume\Http\Controllers\JobStatusController;
use Panelume\Http\Controllers\JobStreamController;
use Panelume\Panel\Panel;
use Panelume\Panel\PanelApiRouteRegistrar;
use Panelume\Panel\PanelRouteRegistrar;

final class JobRouteFamily implements RouteFamily
{
    public function prime(PanelApiRouteRegistrar $api): void
    {
        $api->coreAuth('jobs', 'status');
        $api->coreAuth('jobs', 'stream');
    }

    public function register(PanelApiRouteRegistrar $api, Panel $panel, PanelRouteRegistrar $registrar): void
    {
        $api->route($registrar, $panel, 'GET', '/api/jobs/{id}', [JobStatusController::class, 'show'], 'panel.jobs.status');
        $api->route($registrar, $panel, 'GET', '/api/jobs/{id}/stream', [JobStreamController::class, 'sse'], 'panel.jobs.stream');
    }
}
