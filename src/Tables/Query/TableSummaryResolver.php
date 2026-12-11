<?php

declare(strict_types=1);

namespace Panelume\Tables\Query;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Panelume\Resources\NestedResourceContext;
use Panelume\Resources\NestedResourceContextResolver;
use Panelume\Resources\Resource;
use Panelume\Resources\ResourceRegistry;
use Panelume\Tables\Summarizers\Custom;
use Panelume\Tables\Summarizers\Summarizer;
use Panelume\Tenancy\NullTenancyAdapter;
use Panelume\Tenancy\TenantQueryScope;

/**
 * Phase 10 — computes footer summaries for columns that declare summarizers.
 *
 * Scopes:
 *  - "page": aggregates over the rows already returned for the current page
 *    (or cursor chunk). No extra SQL round-trip.
 *  - "all": one aggregate SQL query over the full filtered/searched set,
 *    reusing the same tenant scope, filters and search as the data query.
 *
 * Without a `summary` request parameter nothing is computed and nothing is
 * added to the response, keeping default payloads unchanged.
 */
class TableSummaryResolver
{
    public const SCOPES = ['page', 'all'];

    private TenantQueryScope $tenantScope;

    public function __construct(?TenantQueryScope $tenantScope = null)
    {
        $this->tenantScope = $tenantScope ?? new TenantQueryScope(new NullTenancyAdapter);
    }

    /**
     * @param  array<string, mixed>  $params  raw request parameters
     * @param  LengthAwarePaginator|array  $result  the resolved data result
     * @return array<string, list<array<string, mixed>>>|null summaries keyed by column name
     */
    public function resolve(
        Resource $resource,
        array $params,
        LengthAwarePaginator|array $result,
        ?NestedResourceContext $parentContext = null,
    ): ?array {
        $scope = isset($params['summary']) ? (string) $params['summary'] : null;

        if ($scope === null) {
            return null;
        }

        if (! in_array($scope, self::SCOPES, true)) {
            throw new \InvalidArgumentException("Summary scope [{$scope}] is not allowed.");
        }

        $config = $this->summaryConfig($resource);

        if ($config === []) {
            return null;
        }

        return $scope === 'page'
            ? $this->summarizeRows($config, $this->rowsOf($result))
            : $this->summarizeQuery($resource, $params, $config, $parentContext);
    }

    /** @return array<string, list<Summarizer>> */
    private function summaryConfig(Resource $resource): array
    {
        $config = [];

        foreach ($resource->getTable()->getColumns() as $column) {
            $summaries = $column->getSummarizers();
            if ($summaries !== []) {
                $config[$column->getName()] = $summaries;
            }
        }

        return $config;
    }

    /**
     * Page scope: PHP aggregation over the fetched rows, plus custom resolvers.
     *
     * @param  array<string, list<Summarizer>>  $config
     * @param  list<array<string, mixed>|object>  $rows
     * @return array<string, list<array<string, mixed>>>
     */
    private function summarizeRows(array $config, array $rows): array
    {
        $summaries = [];

        foreach ($config as $column => $summarizers) {
            $entries = [];
            foreach ($summarizers as $summarizer) {
                if ($summarizer instanceof Custom) {
                    $entries[] = $this->entry($summarizer, $this->toNumber($summarizer->resolve(collect($rows), 'page')));

                    continue;
                }

                $entries = array_merge($entries, $this->aggregateEntries($summarizer, $column, $rows));
            }
            $summaries[$column] = $entries;
        }

        return $summaries;
    }

    /**
     * All scope: one aggregate SQL query for built-in summarizers, custom
     * resolvers receive the prepared (tenant-scoped, filtered) query builder.
     *
     * @param  array<string, list<Summarizer>>  $config
     * @return array<string, list<array<string, mixed>>>
     */
    private function summarizeQuery(
        Resource $resource,
        array $params,
        array $config,
        ?NestedResourceContext $parentContext = null,
    ): array {
        $query = $this->tenantScope->apply($resource, $resource->model()::query());

        if ($parentContext !== null) {
            $nestedResolver = new NestedResourceContextResolver(app(ResourceRegistry::class), $this->tenantScope);
            $nestedResolver->applyParentScope($parentContext, $query);
        }

        $builder = new TableQueryBuilder($resource->getTable(), resourceSlug: $resource->slug());
        $prepared = $builder->prepare($query, $this->normalizeParams($params));

        $grammar = $prepared->getQuery()->getGrammar();
        $selects = [];
        $builtIn = [];
        $summaries = [];

        foreach ($config as $column => $summarizers) {
            foreach ($summarizers as $summarizer) {
                if ($summarizer instanceof Custom) {
                    $summaries[$column][] = $this->entry(
                        $summarizer,
                        $this->toNumber($summarizer->resolve($prepared, 'all')),
                    );

                    continue;
                }

                foreach ($this->sqlFunctions($summarizer) as $function) {
                    $selects[] = sprintf(
                        '%s(%s) as %s',
                        $function,
                        $grammar->wrap($column),
                        $grammar->wrap("fp_{$function}_{$column}"),
                    );
                }
                $builtIn[$column][] = $summarizer;
            }
        }

        if ($selects === []) {
            return $summaries;
        }

        $row = $prepared->getQuery()->selectRaw(implode(', ', $selects))->first();

        foreach ($builtIn as $column => $summarizers) {
            foreach ($summarizers as $summarizer) {
                $summaries[$column][] = $this->sqlEntry($summarizer, $column, $row);
            }
        }

        return $summaries;
    }

    /** @return list<string> SQL aggregate function names */
    private function sqlFunctions(Summarizer $summarizer): array
    {
        return match ($summarizer->type()) {
            'count' => ['count'],
            'sum' => ['sum'],
            'average' => ['avg'],
            'range' => ['min', 'max'],
            default => [],
        };
    }

    /**
     * @param  object|null  $row  aggregate result row (fp_{fn}_{column} attributes)
     */
    private function sqlEntry(Summarizer $summarizer, string $column, ?object $row): array
    {
        $value = fn (string $function): int|float|null => $row === null
            ? null
            : $this->toNumber($row->{"fp_{$function}_{$column}"} ?? null);

        return match ($summarizer->type()) {
            'count' => ['type' => 'count', 'label' => $summarizer->getLabel(), 'format' => $summarizer->getFormat(), 'value' => $value('count')],
            'sum' => ['type' => 'sum', 'label' => $summarizer->getLabel(), 'format' => $summarizer->getFormat(), 'value' => $value('sum')],
            'average' => ['type' => 'average', 'label' => $summarizer->getLabel(), 'format' => $summarizer->getFormat(), 'value' => $value('avg')],
            'range' => [
                'type' => 'range',
                'label' => $summarizer->getLabel(),
                'format' => $summarizer->getFormat(),
                'value' => $value('min'),
                'valueMax' => $value('max'),
            ],
            default => [],
        };
    }

    /**
     * @param  list<array<string, mixed>|object>  $rows
     * @return list<array<string, mixed>>
     */
    private function aggregateEntries(Summarizer $summarizer, string $column, array $rows): array
    {
        if ($summarizer->type() === 'count') {
            return [['type' => 'count', 'label' => $summarizer->getLabel(), 'format' => $summarizer->getFormat(), 'value' => count($rows)]];
        }

        $values = [];
        foreach ($rows as $row) {
            $value = is_array($row) ? ($row[$column] ?? null) : ($row->{$column} ?? null);
            if ($value !== null && $value !== '') {
                $values[] = (float) $value;
            }
        }

        $label = $summarizer->getLabel();
        $format = $summarizer->getFormat();

        return match ($summarizer->type()) {
            'sum' => [['type' => 'sum', 'label' => $label, 'format' => $format, 'value' => $values === [] ? null : array_sum($values)]],
            'average' => [['type' => 'average', 'label' => $label, 'format' => $format, 'value' => $values === [] ? null : array_sum($values) / count($values)]],
            'range' => [[
                'type' => 'range',
                'label' => $label,
                'format' => $format,
                'value' => $values === [] ? null : min($values),
                'valueMax' => $values === [] ? null : max($values),
            ]],
            default => [],
        };
    }

    private function entry(Summarizer $summarizer, int|float|null $value): array
    {
        return [
            'type' => $summarizer->type(),
            'label' => $summarizer->getLabel(),
            'format' => $summarizer->getFormat(),
            'value' => $value,
        ];
    }

    private function rowsOf(LengthAwarePaginator|array $result): array
    {
        if (is_array($result)) {
            return $result['data'] ?? [];
        }

        return $result->items();
    }

    private function toNumber(mixed $value): int|float|null
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? $value + 0 : $value;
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
