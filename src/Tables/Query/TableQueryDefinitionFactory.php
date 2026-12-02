<?php

declare(strict_types=1);

namespace Panelume\Tables\Query;

use Panelume\Tables\Table;

class TableQueryDefinitionFactory
{
    public function build(Table $table): TableQueryDefinition
    {
        $sortable = [];
        $searchable = [];
        $eagerLoads = [];
        $withCounts = [];
        $filterable = [];
        $filterConfig = [];
        $filterInstances = [];

        $schema = $table->toSchema();

        foreach ($schema['columns'] as $column) {
            if ($column['sortable'] ?? false) {
                $sortable[] = $column['name'];
            }
            if ($column['searchable'] ?? false) {
                $searchable[] = $column['name'];
            }
            if ($column['filterable'] ?? false) {
                $filterable[] = $column['name'];
                if (!isset($filterConfig[$column['name']])) {
                    $filterConfig[$column['name']] = [
                        'operator' => 'like',
                        'type' => 'text',
                    ];
                }
            }
            if (isset($column['relation']) && $column['relation']) {
                $type = $column['type'] ?? '';
                if ($type === 'has_many' || $type === 'count') {
                    $withCounts[] = $column['relation'];
                } else {
                    $eagerLoads[] = $column['relation'];
                }
            }
        }

        foreach ($table->getFilters() as $filterObject) {
            if (method_exists($filterObject, 'name')) {
                $filterInstances[$filterObject->name()] = $filterObject;
            }
        }

        foreach ($schema['filters'] as $filter) {
            if (!in_array($filter['name'], $filterable, true)) {
                $filterable[] = $filter['name'];
            }
            $filterConfig[$filter['name']] = [
                'operator' => $filter['operator'] ?? '=',
                'type' => $filter['type'] ?? 'text',
            ];
        }

        return new TableQueryDefinition(
            $sortable,
            $searchable,
            $eagerLoads,
            $withCounts,
            $filterable,
            $filterConfig,
            $filterInstances,
            (string) ($schema['query']['pagination'] ?? 'page'),
        );
    }
}
