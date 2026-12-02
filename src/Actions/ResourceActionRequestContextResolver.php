<?php

declare(strict_types=1);

namespace Panelume\Actions;

use Panelume\Resources\ResourceRecordRequestContextResolver;

class ResourceActionRequestContextResolver
{
    public function __construct(
        private ResourceRecordRequestContextResolver $resourceRecordRequestContextResolver,
        private ?ResourceActionResolver $resourceActionResolver = null,
    ) {
        $this->resourceActionResolver ??= new ResourceActionResolver;
    }

    public function resolve(string $resource, int $id, string $action): ResolvedResourceActionRequest
    {
        $resolvedRecordRequest = $this->resourceRecordRequestContextResolver->resolve($resource, $id);
        $resolvedAction = $this->resourceActionResolver->resolve($resolvedRecordRequest->resource, $action);

        return new ResolvedResourceActionRequest(
            $resolvedRecordRequest->resource,
            $resolvedRecordRequest->record,
            $action,
            $resolvedAction->action,
            $resolvedAction->label,
        );
    }
}
