<?php

declare(strict_types=1);

namespace Panelume\Dashboard\Widgets;

use Panelume\Dashboard\AcceptsDashboardFilters;
use Panelume\Dashboard\AppliesDashboardDateFilter;
use Panelume\Dashboard\Widget;

/**
 * Phase 14 — compact table of latest records for ops dashboards.
 */
class TableWidget extends Widget implements AcceptsDashboardFilters
{
    use AppliesDashboardDateFilter;

    private string $modelClass;

    /** @var list<string> */
    private array $columns = [];

    private int $limit = 8;

    private string $sortColumn = 'created_at';

    private string $sortDirection = 'desc';

    /** @var array<string, string> column => label */
    private array $labels = [];

    public function __construct(string $id, string $label, string $modelClass)
    {
        parent::__construct($id, $label);
        $this->modelClass = $modelClass;
        $this->width = 2;
        $this->height = 2;
    }

    /** @param list<string> $columns */
    public function columns(array $columns): self
    {
        $this->columns = $columns;

        return $this;
    }

    public function limit(int $limit): self
    {
        $this->limit = max(1, min(50, $limit));

        return $this;
    }

    public function sort(string $column, string $direction = 'desc'): self
    {
        $this->sortColumn = $column;
        $this->sortDirection = strtolower($direction) === 'asc' ? 'asc' : 'desc';

        return $this;
    }

    /** @param array<string, string> $labels */
    public function labels(array $labels): self
    {
        $this->labels = $labels;

        return $this;
    }

    public function render(): array
    {
        return $this->renderWithFilters([]);
    }

    public function renderWithFilters(array $filters): array
    {
        $columns = $this->columns !== [] ? $this->columns : ['id', 'created_at'];
        $query = $this->applyDateFilter($this->modelClass, $filters);
        $rows = $query
            ->orderBy($this->sortColumn, $this->sortDirection)
            ->take($this->limit)
            ->get($columns);

        return [
            'type' => 'table',
            'id' => $this->id,
            'label' => $this->label,
            'width' => $this->width,
            'height' => $this->height,
            'columns' => array_map(fn (string $name) => [
                'name' => $name,
                'label' => $this->labels[$name] ?? ucfirst(str_replace('_', ' ', $name)),
            ], $columns),
            'rows' => collect($rows)->map(function ($row) use ($columns) {
                $array = json_decode((string) json_encode($row), true);
                if (! is_array($array)) {
                    return [];
                }

                return array_intersect_key($array, array_flip($columns));
            })->values()->all(),
            'displayField' => $columns[0],
        ];
    }
}
