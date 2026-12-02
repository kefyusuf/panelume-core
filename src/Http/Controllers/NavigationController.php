<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Panelume\Resources\ResourceRegistry;
use Panelume\Support\NavigationRequestHandler;

class NavigationController extends Controller
{
    public function __construct(
        private ResourceRegistry $registry,
        private ?NavigationRequestHandler $navigationRequestHandler = null,
    ) {
        $this->navigationRequestHandler ??= new NavigationRequestHandler($this->registry);
    }

    public function index(): JsonResponse
    {
        return $this->navigationRequestHandler->index();
    }
}
