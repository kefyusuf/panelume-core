<?php

declare(strict_types=1);

namespace Panelume\Resources;

class ResourceRecordRequestContextResolver
{
    public function __construct(private ResourceRequestResolver $resourceRequestResolver) {}

    public function resolve(string $resource, int|string $id): ResolvedResourceRecordRequest
    {
        $resolvedResource = $this->resourceRequestResolver->resolveResource($resource);
        $record = $this->resourceRequestResolver->resolveRecord($resolvedResource, $id);

        return new ResolvedResourceRecordRequest($resolvedResource, $record);
    }
}
