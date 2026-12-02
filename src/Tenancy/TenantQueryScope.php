<?php

declare(strict_types=1);

namespace Panelume\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Panelume\Resources\Resource;

/**
 * Applies tenant scope to resource queries only when the resource is tenant-aware.
 */
final class TenantQueryScope
{
    public function __construct(private TenancyAdapter $adapter) {}

    public function apply(Resource $resource, Builder $query): Builder
    {
        if (! $resource->tenantAware()) {
            return $query;
        }

        return $this->adapter->scopeQuery($query);
    }
}
