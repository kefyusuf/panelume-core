<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Panelume\Resources\ResourceConflictCheckHandler;
use Panelume\Resources\ResourceRecordRequestContextResolver;
use Panelume\Resources\ResourceRegistry;
use Panelume\Resources\ResourceRequestResolver;

class ConflictController extends Controller
{
    public function __construct(
        private ResourceRegistry $registry,
        private ?ResourceRecordRequestContextResolver $resourceRecordRequestContextResolver = null,
        private ?ResourceConflictCheckHandler $resourceConflictCheckHandler = null,
    ) {
        $this->resourceRecordRequestContextResolver ??= new ResourceRecordRequestContextResolver(
            new ResourceRequestResolver($this->registry),
        );
        $this->resourceConflictCheckHandler ??= new ResourceConflictCheckHandler;
    }

    public function check(string $resource, int|string $id): JsonResponse
    {
        $context = $this->resourceRecordRequestContextResolver->resolve($resource, $id);
        $result = $this->resourceConflictCheckHandler->check(
            $context->resource,
            $context->record,
            request('expected_version'),
        );

        return response()->json($result->toArray(), $result->statusCode());
    }
}
