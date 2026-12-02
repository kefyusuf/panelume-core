<?php

declare(strict_types=1);

namespace Panelume\Support;

use Illuminate\Http\JsonResponse;
use Panelume\Resources\ResourceRegistry;

class NavigationRequestHandler
{
    public function __construct(private ResourceRegistry $resourceRegistry) {}

    public function index(?string $prefix = null): JsonResponse
    {
        $builder = new NavigationBuilder(
            $this->resourceRegistry,
            $prefix ?? config('fastpanel.prefix', 'admin'),
        );

        return response()->json([
            'items' => $builder->build(),
        ]);
    }
}
