<?php

declare(strict_types=1);

namespace Panelume\Tables\Query;

use Panelume\Resources\Resource;
use Panelume\Tenancy\TenantQueryScope;

class TableExportDataResolver
{
    public function __construct(private ?TenantQueryScope $tenantScope = null) {}

    public function resolve(Resource $resource, array $parameters, bool $stream = false): ResolvedTableExportData
    {
        $query = $resource->model()::query();
        if ($resource->tenantAware()) {
            $tenantScope = $this->tenantScope ?? app(TenantQueryScope::class);
            $query = $tenantScope->apply($resource, $query, requireTenant: true);
        }

        $table = $resource->getTable();
        $columns = $table->toSchema()['columns'] ?? [];
        $query = (new TableQueryBuilder($table, resourceSlug: $resource->slug()))->prepare(
            $query,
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
