<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Panelume\Resources\ResourceRegistry;
use Panelume\Support\OpenApiGenerator;

class OpenApiController extends Controller
{
    public function __construct(
        private ResourceRegistry $registry
    ) {}

    /** @return JsonResponse */
    public function json()
    {
        $generator = new OpenApiGenerator($this->registry);

        return response()->json($generator->generate());
    }
}
