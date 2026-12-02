<?php

declare(strict_types=1);

namespace Panelume\Tables\Query;

use Panelume\Resources\Resource;
use Panelume\Tenancy\NullTenancyAdapter;
use Panelume\Tenancy\TenantQueryScope;

class TableExportDataResolver
{
    private TenantQueryScope $tenantScope;

    public function __construct(?TenantQueryScope $tenantScope = null)
    {
        $this->tenantScope = $tenantScope ?? new TenantQueryScope(new NullTenancyAdapter);
    }

    public function resolve(Resource $resource, array $parameters, bool $stream = false): ResolvedTableExportData
    {
        $table = $resource->getTable();
        $columns = $table->toSchema()['columns'] ?? [];
        $query = (new TableQueryBuilder($table, resourceSlug: $resource->slug()))->prepare(
            $this->tenantScope->apply($resource, $resource->model()::query()),
            $parameters,
        );

        return new ResolvedTableExportData(
            array_map(
                fn (array $column): string => (string) ($column['label'] ?? $column['name']),
                $columns,
            ),
            array_map(
                fn (array $column): string => (string) $column['name'],
                $columns,
            ),
            $stream ? $query->lazy(500) : $query->get(),
        );
    }
}
