<?php

declare(strict_types=1);

namespace Panelume\Tables\Query;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Panelume\Tables\Table;

class TableQueryBuilder
{
    private TableQueryDefinition $definition;

    private TableQueryApplier $applier;

    private TableCursorPaginator $cursorPaginator;

    public function __construct(
        private Table $table,
        ?TableQueryDefinitionFactory $definitionFactory = null,
        ?TableQueryApplier $applier = null,
        ?TableCursorPaginator $cursorPaginator = null,
        private ?string $resourceSlug = null,
    ) {
        $definitionFactory ??= new TableQueryDefinitionFactory;
        $this->definition = $definitionFactory->build($table);
        $this->applier = $applier ?? new TableQueryApplier;
        $this->cursorPaginator = $cursorPaginator ?? new TableCursorPaginator;
    }

    public function apply(Builder $query, array $params): LengthAwarePaginator|array
    {
        $params = $this->normalizeParams($params);

        if (isset($params['cursor']) || $this->definition->usesCursorPagination()) {
            return $this->applyCursor($query, $params);
        }

        $query = $this->prepare($query, $params);

        $perPage = TablePagination::perPage($params['per_page'] ?? null);
        $page = (int) ($params['page'] ?? 1);

        return $query->paginate($perPage, ['*'], 'page', $page);
    }

    public function prepare(Builder $query, array $params): Builder
    {
        return $this->applier->apply($query, $this->definition, $this->normalizeParams($params), resourceSlug: $this->resourceSlug);
    }

    public function applyCursor(Builder $query, array $params): array
    {
        $params = $this->normalizeParams($params);
        $query = $this->applier->apply($query, $this->definition, $params, true, $this->resourceSlug);

        return $this->cursorPaginator->paginate($query, $this->definition, $params);
    }

    public function applySearch(Builder $query, ?string $search): Builder
    {
        return $this->applier->applySearch($query, $this->definition, $search);
    }

    public function applySort(Builder $query, ?string $sort): Builder
    {
        return $this->applier->applySort($query, $this->definition, $sort);
    }

    public function applyFilters(Builder $query, array $filters): Builder
    {
        return $this->applier->applyFilters($query, $this->definition, $filters);
    }

    public function getSortableColumns(): array
    {
        return $this->definition->sortable();
    }

    public function getSearchableColumns(): array
    {
        return $this->definition->searchable();
    }

    public function getFilterableColumns(): array
    {
        return $this->definition->filterable();
    }

    public function getEagerLoads(): array
    {
        return $this->definition->eagerLoads();
    }

    public function getWithCounts(): array
    {
        return $this->definition->withCounts();
    }

    private function normalizeParams(array $params): array
    {
        $filters = [];

        if (array_key_exists('filter', $params)) {
            $filters = array_merge($filters, $this->decodeFilters($params['filter']));
        }

        if (array_key_exists('filters', $params)) {
            $filters = array_merge($filters, $this->decodeFilters($params['filters']));
        }

        if (!empty($filters) || array_key_exists('filter', $params) || array_key_exists('filters', $params)) {
            $params['filter'] = $filters;
        }

        return $params;
    }

    private function decodeFilters(mixed $filters): array
    {
        if (is_array($filters)) {
            return $filters;
        }

        if (!is_string($filters) || trim($filters) === '') {
            return [];
        }

        $decoded = json_decode($filters, true);

        return json_last_error() === JSON_ERROR_NONE && is_array($decoded) ? $decoded : [];
    }
}
