<?php

declare(strict_types=1);

namespace Panelume\Dashboard;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Phase 14 — shared helpers for built-in widgets that honor dashboard filters.
 */
trait AppliesDashboardDateFilter
{
    private ?string $dateColumn = null;

    /** Column used when a `date_range` dashboard filter is present. */
    public function dateColumn(string $column): static
    {
        $this->dateColumn = $column;

        return $this;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{0: ?string, 1: ?string} [start, end]
     */
    protected function dateBounds(array $filters): array
    {
        $start = $filters['start'] ?? $filters['date_start'] ?? null;
        $end = $filters['end'] ?? $filters['date_end'] ?? null;

        if (is_array($start)) {
            $start = $start['start'] ?? $start[0] ?? null;
        }
        if (is_array($end)) {
            $end = $end['end'] ?? $end[1] ?? null;
        }

        return [
            $this->normalizeDate($start),
            $this->normalizeDate($end),
        ];
    }

    protected function normalizeDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        $string = (string) $value;

        return preg_match('/^\d{4}-\d{2}-\d{2}/', $string) === 1 ? substr($string, 0, 10) : null;
    }

    /**
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $modelClass
     * @param  array<string, mixed>  $filters
     * @return Builder<TModel>
     */
    protected function applyDateFilter(string $modelClass, array $filters): Builder
    {
        /** @var Builder<TModel> $query */
        $query = $modelClass::query();
        $column = $this->dateColumn ?? 'created_at';
        [$start, $end] = $this->dateBounds($filters);

        if ($start !== null) {
            $query->whereDate($column, '>=', $start);
        }
        if ($end !== null) {
            $query->whereDate($column, '<=', $end);
        }

        return $query;
    }

    protected function applyDateFilterToCallbackResult(mixed $value, array $filters): mixed
    {
        return $value;
    }
}
