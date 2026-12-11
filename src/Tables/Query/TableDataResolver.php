<?php

declare(strict_types=1);

namespace Panelume\Tables\Query;

use Illuminate\Pagination\LengthAwarePaginator;
use Panelume\Resources\NestedResourceContext;
use Panelume\Resources\NestedResourceContextResolver;
use Panelume\Resources\Resource;
use Panelume\Resources\ResourceRegistry;
use Panelume\Tenancy\NullTenancyAdapter;
use Panelume\Tenancy\TenantQueryScope;

class TableDataResolver
{
    private TenantQueryScope $tenantScope;

    private ?NestedResourceContextResolver $nestedResolver;

    public function __construct(
        ?TenantQueryScope $tenantScope = null,
        ?NestedResourceContextResolver $nestedResolver = null,
    ) {
        $this->tenantScope = $tenantScope ?? new TenantQueryScope(new NullTenancyAdapter);
        $this->nestedResolver = $nestedResolver;
    }

    public function resolve(
        Resource $resource,
        array $params,
        ?NestedResourceContext $parentContext = null,
    ): LengthAwarePaginator|array {
        $query = $this->tenantScope->apply($resource, $resource->model()::query());

        if ($parentContext !== null) {
            $this->resolver()->applyParentScope($parentContext, $query);
        }

        $builder = new TableQueryBuilder($resource->getTable(), resourceSlug: $resource->slug());

        return $builder->apply($query, $this->normalizeParams($params));
    }

    private function resolver(): NestedResourceContextResolver
    {
        return $this->nestedResolver ??= new NestedResourceContextResolver(
            app(ResourceRegistry::class),
            $this->tenantScope,
        );
    }

    public function preview(
        Resource $resource,
        int $perPage = 15,
        ?NestedResourceContext $parentContext = null,
    ): array {
        $result = $this->resolve($resource, ['per_page' => $perPage], $parentContext);

        if (is_array($result)) {
            return $result['data'] ?? [];
        }

        return $result->items();
    }

    private function normalizeParams(array $params): array
    {
        if (isset($params['filter']) && is_string($params['filter'])) {
            $decoded = json_decode($params['filter'], true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $params['filter'] = $decoded;
            }
        }

        return $params;
    }
}
