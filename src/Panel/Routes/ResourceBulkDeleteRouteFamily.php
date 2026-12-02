<?php

declare(strict_types=1);

namespace Panelume\Panel\Routes;

use Panelume\Http\Controllers\ResourceBulkDeleteController;
use Panelume\Panel\Panel;
use Panelume\Panel\PanelApiRouteRegistrar;
use Panelume\Panel\PanelRouteRegistrar;

/**
 * Literal `/api/{resource}/bulk-delete` must register before `/api/jobs/{id}`
 * so `POST /api/jobs/bulk-delete` stays a bulk-delete, not a job id.
 */
final class ResourceBulkDeleteRouteFamily implements RouteFamily
{
    public function prime(PanelApiRouteRegistrar $api): void
    {
        $api->coreResource('resource', 'bulk-delete', 'delete');
    }

    public function register(PanelApiRouteRegistrar $api, Panel $panel, PanelRouteRegistrar $registrar): void
    {
        $api->route($registrar, $panel, 'POST', '/api/{resource}/bulk-delete', [ResourceBulkDeleteController::class, 'destroy'], 'panel.resource.bulk-delete');
    }
}
