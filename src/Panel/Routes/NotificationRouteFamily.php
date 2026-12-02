<?php

declare(strict_types=1);

namespace Panelume\Panel\Routes;

use Panelume\Http\Controllers\NotificationController;
use Panelume\Http\Controllers\SseController;
use Panelume\Panel\Panel;
use Panelume\Panel\PanelApiRouteRegistrar;
use Panelume\Panel\PanelRouteRegistrar;

final class NotificationRouteFamily implements RouteFamily
{
    public function prime(PanelApiRouteRegistrar $api): void
    {
        $api->coreAuth('notifications', 'stream');
        $api->coreAuth('notifications', 'index');
        $api->coreAuth('notifications', 'mark-read');
        $api->coreAuth('notifications', 'mark-all-read');
        $api->coreAuth('notifications', 'unread-count');
    }

    public function register(PanelApiRouteRegistrar $api, Panel $panel, PanelRouteRegistrar $registrar): void
    {
        if (getenv('FASTPANEL_DISABLE_SSE') !== '1' && config('fastpanel.notifications.sse.enabled', true)) {
            $api->route($registrar, $panel, 'GET', '/api/sse/notifications', [SseController::class, 'stream'], 'panel.notifications.stream');
        }

        $api->route($registrar, $panel, 'GET', '/api/notifications', [NotificationController::class, 'index'], 'panel.notifications.index');
        $api->route($registrar, $panel, 'POST', '/api/notifications/{id}/read', [NotificationController::class, 'markAsRead'], 'panel.notifications.mark-read')->whereNumber('id');
        $api->route($registrar, $panel, 'POST', '/api/notifications/read-all', [NotificationController::class, 'markAllAsRead'], 'panel.notifications.mark-all-read');
        $api->route($registrar, $panel, 'GET', '/api/notifications/unread-count', [NotificationController::class, 'unreadCount'], 'panel.notifications.unread-count');
    }
}
