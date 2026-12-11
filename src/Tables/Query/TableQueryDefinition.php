<?php

declare(strict_types=1);

namespace Panelume\Tables\Query;

class TableQueryDefinition
{
    public function __construct(
        private array $sortable,
        private array $searchable,
        private array $eagerLoads,
        private array $withCounts,
        private array $filterable,
        private array $filterConfig,
        private array $filterInstances,
        private string $pagination
    ) {}

    public function sortable(): array
    {
        return $this->sortable;
    }

    public function searchable(): array
    {
        return $this->searchable;
    }

    public function eagerLoads(): array
    {
        return $this->eagerLoads;
    }

    public function withCounts(): array
    {
        return $this->withCounts;
    }

    public function filterable(): array
    {
        return $this->filterable;
    }

    public function filterConfig(): array
    {
        return $this->filterConfig;
    }

    public function filterInstances(): array
    {
        return $this->filterInstances;
    }

    public function pagination(): string
    {
        return $this->pagination;
    }

    public function usesCursorPagination(): bool
    {
        return $this->pagination === 'cursor';
    }
}
