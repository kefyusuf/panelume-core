<?php

declare(strict_types=1);

namespace Panelume\Tables\Query;

use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Grammars\PostgresGrammar;
use Panelume\Plugins\PluginRegistry;

class TableQueryApplier
{
    public function __construct(
        private ?PluginRegistry $pluginRegistry = null
    ) {}

    public function apply(Builder $query, TableQueryDefinition $definition, array $params, bool $cursorMode = false, ?string $resourceSlug = null): Builder
    {
        $query = $this->applySearch($query, $definition, $params['search'] ?? null);
        $query = $cursorMode
            ? $this->applySortForCursor($query, $definition, $params['sort'] ?? null)
            : $this->applySort($query, $definition, $params['sort'] ?? null);
        $query = $this->applyFilters($query, $definition, $params['filter'] ?? []);
        $query = $this->applyEagerLoads($query, $definition);
        $query = $this->applyWithCounts($query, $definition);

        return $this->applyPluginHooks($query, $resourceSlug);
    }

    public function applySearch(Builder $query, TableQueryDefinition $definition, ?string $search): Builder
    {
        $searchable = $definition->searchable();
        if ($search === null || $search === '' || $searchable === []) {
            return $query;
        }

        $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

        return $query->where(function (Builder $scopedQuery) use ($pattern, $searchable): void {
            foreach ($searchable as $column) {
                if (str_contains($column, '.')) {
                    [$relation, $field] = explode('.', $column, 2);
                    $scopedQuery->orWhereHas($relation, fn (Builder $related) => $this->whereContains($related, $field, $pattern));

                    continue;
                }

                $scopedQuery->orWhere(fn (Builder $row) => $this->whereContains($row, $column, $pattern));
            }
        });
    }

    private function whereContains(Builder $query, string $column, string $pattern): void
    {
        $grammar = $query->getQuery()->getGrammar();
        $name = $grammar->wrap($query->getModel()->qualifyColumn($column));
        $operator = $grammar instanceof PostgresGrammar ? 'ILIKE' : 'LIKE';
        $query->whereRaw("{$name} {$operator} ? ESCAPE '!'", [$pattern]);
    }

    public function applySort(Builder $query, TableQueryDefinition $definition, ?string $sort): Builder
    {
        $sortParts = $this->resolveSortParts($sort, $definition->sortable());

        if ($sortParts === null) {
            return $query;
        }

        [$column, $direction] = $sortParts;
        $query->orderBy($column, $direction);

        return $query;
    }

    public function applySortForCursor(Builder $query, TableQueryDefinition $definition, ?string $sort): Builder
    {
        $key = $query->getModel()->getQualifiedKeyName();
        $sortParts = $this->resolveSortParts($sort, $definition->sortable());
        if ($sortParts === null) {
            $query->orderBy($key);

            return $query;
        }

        [$column, $direction] = $sortParts;
        $column = $query->getModel()->qualifyColumn($column);
        if ($column !== $key) {
            $query->orderBy($column, $direction);
        }

        $query->orderBy($key, $direction);

        return $query;
    }

    public function applyFilters(Builder $query, TableQueryDefinition $definition, array $filters): Builder
    {
        $filterable = $definition->filterable();
        $filterInstances = $definition->filterInstances();
        $filterConfig = $definition->filterConfig();

        foreach ($filters as $field => $value) {
            if (!in_array($field, $filterable, true)) {
                throw new \InvalidArgumentException("Filter field [{$field}] is not allowed.");
            }

            if ($value === '' || $value === null) {
                continue;
            }

            if (isset($filterInstances[$field])) {
                $query = $filterInstances[$field]->apply($query, $value);

                continue;
            }

            $config = $filterConfig[$field] ?? ['operator' => '='];
            $operator = $config['operator'];

            if ($operator === 'like') {
                $query->where($field, 'like', "%{$value}%");
            } elseif ($operator === 'in') {
                $values = is_array($value) ? $value : explode(',', $value);
                $query->whereIn($field, $values);
            } else {
                $query->where($field, $operator, $value);
            }
        }

        return $query;
    }

    public function applyEagerLoads(Builder $query, TableQueryDefinition $definition): Builder
    {
        $eagerLoads = $definition->eagerLoads();

        if (!empty($eagerLoads)) {
            $query->with($eagerLoads);
        }

        return $query;
    }

    public function applyWithCounts(Builder $query, TableQueryDefinition $definition): Builder
    {
        $withCounts = $definition->withCounts();

        if (!empty($withCounts)) {
            $query->withCount($withCounts);
        }

        return $query;
    }

    private function applyPluginHooks(Builder $query, ?string $resourceSlug): Builder
    {
        if ($resourceSlug === null) {
            return $query;
        }

        return $this->resolvePluginRegistry()?->applyQueryHooks($query, $resourceSlug) ?? $query;
    }

    private function resolveSortParts(?string $sort, array $sortable): ?array
    {
        if (!$sort) {
            return null;
        }

        $direction = 'asc';
        $column = $sort;

        if (str_starts_with($sort, '-')) {
            $direction = 'desc';
            $column = substr($sort, 1);
        }

        if (!in_array($column, $sortable, true)) {
            throw new \InvalidArgumentException("Sort field [{$column}] is not allowed.");
        }

        return [$column, $direction];
    }

    private function resolvePluginRegistry(): ?PluginRegistry
    {
        if ($this->pluginRegistry instanceof PluginRegistry) {
            return $this->pluginRegistry;
        }

        $container = Container::getInstance();

        return $container->bound(PluginRegistry::class) ? $container->make(PluginRegistry::class) : null;
    }
}
