<?php

declare(strict_types=1);

namespace Panelume\Tables;

use Panelume\Actions\Action;
use Panelume\Tables\Columns\Column;
use Panelume\Tables\Filters\Filter;

class Table
{
    private array $columns = [];

    private array $filters = [];

    private array $actions = [];

    private bool $importable = false;

    /** @var list<string> Phase 16 — create | update | upsert */
    private array $importModes = ['create'];

    /** @var list<string> Phase 16 — columns used to match existing rows for update/upsert */
    private array $importUniqueColumns = [];

    private array $queryConfig = [
        'defaultSort' => null,
        'pagination' => 'page',
        'perPageOptions' => [10, 25, 50, 100],
        'stickyHeader' => false,
        'expandableRelation' => null,
        'groupBy' => null,
        'groupsOnly' => false,
        'emptyMessage' => null,
        'emptyDescription' => null,
    ];

    public function columns(array $columns): static
    {
        $this->columns = $columns;

        return $this;
    }

    public function filters(array $filters): static
    {
        $this->filters = $filters;

        return $this;
    }

    public function actions(array $actions): static
    {
        $this->actions = $actions;

        return $this;
    }

    public function defaultSort(?string $column): static
    {
        $this->queryConfig['defaultSort'] = $column;

        return $this;
    }

    public function cursorPagination(bool $cursor = true): static
    {
        $this->queryConfig['pagination'] = $cursor ? 'cursor' : 'page';

        return $this;
    }

    public function stickyHeader(bool $sticky = true): static
    {
        $this->queryConfig['stickyHeader'] = $sticky;

        return $this;
    }

    public function expandableRows(string $relation): static
    {
        $this->queryConfig['expandableRelation'] = $relation;

        return $this;
    }

    public function groupBy(string $column): static
    {
        $this->queryConfig['groupBy'] = $column;

        return $this;
    }

    /**
     * Row grouping is a presentation-level hint (groups are rendered from the
     * page rows, never via SQL GROUP BY). When enabled, the UI only offers
     * grouped rendering.
     */
    public function groupsOnly(bool $groupsOnly = true): static
    {
        $this->queryConfig['groupsOnly'] = $groupsOnly;

        return $this;
    }

    /**
     * Opt-in CSV import surface (Phase 11): adds the toolbar import wizard and
     * the /api/{resource}/import* endpoints. Rows are validated against the
     * resource form and created through the same write path as REST create.
     *
     * Phase 16 — pass allowed modes to enable update/upsert:
     *   ->importable(['create', 'upsert'])->importUniqueColumns('email')
     *
     * @param  bool|list<string>  $modes
     */
    public function importable(bool|array $modes = true): static
    {
        if ($modes === true) {
            $this->importable = true;
            $this->importModes = ['create'];

            return $this;
        }

        if ($modes === false) {
            $this->importable = false;

            return $this;
        }

        $allowed = ['create', 'update', 'upsert'];
        $normalized = [];
        foreach ($modes as $mode) {
            $mode = strtolower((string) $mode);
            if (in_array($mode, $allowed, true)) {
                $normalized[] = $mode;
            }
        }

        $this->importable = $normalized !== [];
        $this->importModes = $normalized !== [] ? array_values(array_unique($normalized)) : ['create'];

        return $this;
    }

    /** Columns that uniquely identify a row for update/upsert (composite allowed). */
    public function importUniqueColumns(string|array $columns): static
    {
        $this->importUniqueColumns = is_array($columns)
            ? array_values(array_map('strval', $columns))
            : [$columns];

        return $this;
    }

    public function isImportable(): bool
    {
        return $this->importable;
    }

    /** @return list<string> */
    public function importModes(): array
    {
        return $this->importModes;
    }

    /** @return list<string> */
    public function getImportUniqueColumns(): array
    {
        return $this->importUniqueColumns;
    }

    public function emptyMessage(?string $message): static
    {
        $this->queryConfig['emptyMessage'] = $message;

        return $this;
    }

    public function emptyDescription(?string $description): static
    {
        $this->queryConfig['emptyDescription'] = $description;

        return $this;
    }

    public function toSchema(): array
    {
        $relations = [];
        $seen = [];
        foreach ($this->columns as $column) {
            $schema = $column->toSchema();
            if (isset($schema['relation']) && $schema['relation']) {
                $relName = $schema['relation'];
                if (!isset($seen[$relName])) {
                    $relations[] = [
                        'name' => $relName,
                        'type' => $schema['type'],
                        'column' => $schema['name'],
                    ];
                    $seen[$relName] = true;
                }
            }
        }

        $schema = [
            'columns' => array_map(fn (Column $c) => $c->toSchema(), $this->columns),
            'filters' => array_map(fn (Filter $f) => $f->toSchema(), $this->filters),
            'actions' => array_map(fn (Action $a) => $a->toSchema(), $this->actions),
            'relations' => $relations,
            'query' => $this->queryConfig,
        ];

        // Additive only when enabled so v1 fixtures stay stable (D-B).
        if ($this->importable) {
            $schema['import'] = [
                'enabled' => true,
                'modes' => $this->importModes,
                'uniqueColumns' => $this->importUniqueColumns,
            ];
        }

        return $schema;
    }

    public function getFilters(): array
    {
        return $this->filters;
    }

    /** @return list<Column> */
    public function getColumns(): array
    {
        return $this->columns;
    }
}
