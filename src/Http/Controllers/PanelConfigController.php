<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Panelume\Panel\PanelConfigHandler;
use Panelume\Panel\PanelRegistry;
use Panelume\Panel\PanelRouteContextResolver;
use Panelume\Resources\ResourceRegistry;

class PanelConfigController extends Controller
{
    public function __construct(
        private PanelRegistry $panelRegistry,
        private ?PanelRouteContextResolver $panelRouteContextResolver = null,
        private ?PanelConfigHandler $panelConfigHandler = null,
    ) {
        $this->panelRouteContextResolver ??= new PanelRouteContextResolver($this->panelRegistry);
        $this->panelConfigHandler ??= new PanelConfigHandler(
            $this->panelRouteContextResolver,
            app(ResourceRegistry::class),
        );
    }

    public function show(): JsonResponse
    {
        return $this->panelConfigHandler->show(request());
    }
}
