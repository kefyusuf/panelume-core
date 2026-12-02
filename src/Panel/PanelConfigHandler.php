<?php

declare(strict_types=1);

namespace Panelume\Panel;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Panelume\Resources\ResourceRegistry;
use Panelume\Support\NavigationBuilder;

class PanelConfigHandler
{
    public function __construct(
        private PanelRouteContextResolver $panelRouteContextResolver,
        private ResourceRegistry $resourceRegistry,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $panel = $this->panelRouteContextResolver->resolve($request);

        if (!$panel) {
            abort(404, 'Panel not found');
        }

        $navigationBuilder = new NavigationBuilder(
            $this->resourceRegistry,
            panel: $panel,
        );

        $config = $panel->toArray();
        $config['navigation'] = $navigationBuilder->build();
        $config['locale'] = app()->getLocale();
        $config['availableLocales'] = config('fastpanel.available_locales', []);

        return response()->json($config);
    }
}
