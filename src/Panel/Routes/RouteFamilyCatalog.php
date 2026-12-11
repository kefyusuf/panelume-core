<?php

declare(strict_types=1);

namespace Panelume\Panel\Routes;

/**
 * Fixed composition order. Literal paths must be registered before parameterized
 * shadows (themes/import before {resource}/import; export formats before queue).
 * Nested resource routes belong to ResourceRouteFamily and stay last.
 */
final class RouteFamilyCatalog
{
    /**
     * @return list<RouteFamily>
     */
    public static function default(): array
    {
        return [
            new SchemaRouteFamily,
            new PanelSurfaceRouteFamily,
            new PluginRouteFamily,
            new AiRouteFamily,
            new MediaRouteFamily,
            new ExportRouteFamily,
            // bulk-delete before jobs: /api/jobs/bulk-delete stays bulk-delete
            new ResourceBulkDeleteRouteFamily,
            new JobRouteFamily,
            new RelationRouteFamily,
            new NotificationRouteFamily,
            new ThemeRouteFamily,
            new ImportRouteFamily,
            new ResourceRouteFamily,
        ];
    }
}
