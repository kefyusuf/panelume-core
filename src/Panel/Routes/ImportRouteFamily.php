<?php

declare(strict_types=1);

namespace Panelume\Panel\Routes;

use Panelume\Http\Controllers\ResourceImportController;
use Panelume\Panel\Panel;
use Panelume\Panel\PanelApiRouteRegistrar;
use Panelume\Panel\PanelRouteRegistrar;

final class ImportRouteFamily implements RouteFamily
{
    public function prime(PanelApiRouteRegistrar $api): void
    {
        foreach (['import-preview', 'import-start', 'import-failed'] as $importVerb) {
            $api->coreResource('resource', $importVerb, 'create');
        }
    }

    public function register(PanelApiRouteRegistrar $api, Panel $panel, PanelRouteRegistrar $registrar): void
    {
        // Must register AFTER the literal themes/import route so {resource}
        // cannot shadow it.
        $api->route($registrar, $panel, 'POST', '/api/{resource}/import/preview', [ResourceImportController::class, 'preview'], 'panel.resource.import-preview');
        $api->route($registrar, $panel, 'POST', '/api/{resource}/import', [ResourceImportController::class, 'start'], 'panel.resource.import-start');
        $api->route($registrar, $panel, 'GET', '/api/{resource}/import/{job}/failed-rows', [ResourceImportController::class, 'failedRows'], 'panel.resource.import-failed')->whereUuid('job');
    }
}
