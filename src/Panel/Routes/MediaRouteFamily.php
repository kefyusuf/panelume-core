<?php

declare(strict_types=1);

namespace Panelume\Panel\Routes;

use Panelume\Http\Controllers\MediaController;
use Panelume\Http\Controllers\UploadController;
use Panelume\Panel\Panel;
use Panelume\Panel\PanelApiRouteRegistrar;
use Panelume\Panel\PanelRouteRegistrar;

final class MediaRouteFamily implements RouteFamily
{
    public function prime(PanelApiRouteRegistrar $api): void
    {
        $api->coreAuth('media', 'index');
        $api->coreGate('media', 'delete', 'uploadFastPanelMedia');
        $api->coreGate('media', 'reorder', 'uploadFastPanelMedia');
        $api->coreGate('upload', 'create', 'uploadFastPanelMedia');
    }

    public function register(PanelApiRouteRegistrar $api, Panel $panel, PanelRouteRegistrar $registrar): void
    {
        $api->route($registrar, $panel, 'POST', '/api/upload', [UploadController::class, 'upload'], 'panel.upload.create');
        $api->route($registrar, $panel, 'GET', '/api/media', [MediaController::class, 'index'], 'panel.media.index');
        $api->route($registrar, $panel, 'DELETE', '/api/media/{id}', [MediaController::class, 'destroy'], 'panel.media.delete')->whereNumber('id');
        $api->route($registrar, $panel, 'PUT', '/api/media/reorder', [MediaController::class, 'reorder'], 'panel.media.reorder');
    }
}
