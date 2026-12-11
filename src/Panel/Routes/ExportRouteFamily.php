<?php

declare(strict_types=1);

namespace Panelume\Panel\Routes;

use Panelume\Http\Controllers\DataExportController;
use Panelume\Http\Controllers\ResourceExportController;
use Panelume\Panel\Panel;
use Panelume\Panel\PanelApiRouteRegistrar;
use Panelume\Panel\PanelRouteRegistrar;

final class ExportRouteFamily implements RouteFamily
{
    public function prime(PanelApiRouteRegistrar $api): void
    {
        foreach (['csv', 'pdf', 'docx', 'xlsx'] as $format) {
            $api->coreResource('export', $format, 'viewAny');
        }
        $api->coreResource('export', 'queue-csv', 'viewAny');
        $api->coreResource('export', 'queue', 'viewAny');
        $api->coreResource('export', 'download', 'viewAny');
    }

    public function register(PanelApiRouteRegistrar $api, Panel $panel, PanelRouteRegistrar $registrar): void
    {
        foreach (['csv', 'pdf', 'docx', 'xlsx'] as $format) {
            $api->route($registrar, $panel, 'GET', "/api/{resource}/export/{$format}", [DataExportController::class, $format], "panel.export.{$format}");
        }

        // Queued export (csv|xlsx|pdf). Register after literal export/{format}.
        $api->route($registrar, $panel, 'POST', '/api/{resource}/export/csv/queue', [ResourceExportController::class, 'start'], 'panel.export.queue-csv');
        $api->route($registrar, $panel, 'POST', '/api/{resource}/export/{format}/queue', [ResourceExportController::class, 'start'], 'panel.export.queue')
            ->where('format', 'csv|xlsx|pdf');
        $api->route($registrar, $panel, 'GET', '/api/{resource}/export/{job}/download', [ResourceExportController::class, 'download'], 'panel.export.download')->where('job', '[0-9a-fA-F-]{36}');
    }
}
