<?php

declare(strict_types=1);

namespace Panelume\Tables\Query;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use InvalidArgumentException;
use Panelume\Resources\StrictRecordIdList;

class TableCursorPaginator
{
    public function paginate(Builder $query, TableQueryDefinition $definition, array $params): array
    {
        $model = $query->getModel();
        $key = $model->getKeyName();
        [$column, $sortDirection] = $this->resolveSort($params['sort'] ?? null, $definition->sortable(), $key);
        $perPage = TablePagination::perPage($params['per_page'] ?? null);
        $cursor = $params['cursor'] ?? null;
        $windowDirection = $params['direction'] ?? 'next';
        if (! in_array($windowDirection, ['next', 'prev'], true)) {
            throw new InvalidArgumentException('Invalid cursor direction.');
        }

        $backwards = $cursor !== null && $windowDirection === 'prev';
        $queryDirection = $backwards ? ($sortDirection === 'asc' ? 'desc' : 'asc') : $sortDirection;
        $sortColumn = $model->qualifyColumn($column);
        $keyColumn = $model->getQualifiedKeyName();

        if ($cursor !== null) {
            if (! is_string($cursor)) {
                throw new InvalidArgumentException('Invalid cursor format.');
            }
            [$value, $recordKey] = $this->decode($cursor, $column, $sortDirection, $model->getKeyType() === 'int');
            if (! StrictRecordIdList::isValid($model, $recordKey)) {
                throw new InvalidArgumentException('Invalid cursor key.');
            }
            $this->restrict($query, $sortColumn, $keyColumn, $value, $recordKey, $queryDirection, $backwards);
        }

        $query->reorder();
        if ($column !== $key) {
            $wrapped = $query->getQuery()->getGrammar()->wrap($sortColumn);
            $nullDirection = $backwards ? 'desc' : 'asc';
            $query->orderByRaw("CASE WHEN {$wrapped} IS NULL THEN 1 ELSE 0 END {$nullDirection}");
            $query->orderBy($sortColumn, $queryDirection);
        }
        $query->orderBy($keyColumn, $queryDirection);
        try {
            $query->take($perPage + 1);
            $rows = $query->get();
        } catch (QueryException $exception) {
            if ($cursor !== null && in_array((string) $exception->getCode(), ['22P02', '22003', '22007', '22008'], true)) {
                throw new InvalidArgumentException('Invalid cursor value.', previous: $exception);
            }
            throw $exception;
        }

        $hasMore = $rows->count() > $perPage;
        if ($hasMore) {
            $rows->pop();
        }
        if ($backwards) {
            $rows = $rows->reverse()->values();
        }

        $hasPrevious = $backwards ? $hasMore : $cursor !== null;
        $hasNext = $backwards || $hasMore;

        return [
            'data' => $rows->toArray(),
            'next_cursor' => $hasNext ? $this->encode($rows->last(), $column, $sortDirection) : null,
            'prev_cursor' => $hasPrevious ? $this->encode($rows->first(), $column, $sortDirection) : null,
            'perPage' => $perPage,
        ];
    }

    private function restrict(
        Builder $query,
        string $sortColumn,
        string $keyColumn,
        mixed $value,
        int|string $recordKey,
        string $direction,
        bool $backwards,
    ): void {
        $operator = $direction === 'asc' ? '>' : '<';
        if ($sortColumn === $keyColumn) {
            $query->where($keyColumn, $operator, $recordKey);

            return;
        }

        $query->where(function (Builder $rows) use ($sortColumn, $keyColumn, $value, $recordKey, $operator, $backwards): void {
            if ($value === null) {
                $rows->where(fn (Builder $ties) => $ties->whereNull($sortColumn)->where($keyColumn, $operator, $recordKey));
                if ($backwards) {
                    $rows->orWhereNotNull($sortColumn);
                }

                return;
            }

            $rows->where($sortColumn, $operator, $value)
                ->orWhere(fn (Builder $ties) => $ties->where($sortColumn, $value)->where($keyColumn, $operator, $recordKey));
            if (! $backwards) {
                $rows->orWhereNull($sortColumn);
            }
        });
    }

    private function encode(?Model $row, string $column, string $direction): ?string
    {
        if ($row === null) {
            return null;
        }

        $payload = json_encode([
            'value' => $row->getRawOriginal($column),
            'key' => $row->getKey(),
            'column' => $column,
            'direction' => $direction,
        ], JSON_THROW_ON_ERROR);

        return rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');
    }

    /** @return array{mixed, int|string} */
    private function decode(string $cursor, string $column, string $direction, bool $integerKey): array
    {
        $decoded = base64_decode(strtr($cursor, '-_', '+/'), true);
        if (is_string($decoded)) {
            $payload = json_decode($decoded, true);
            if (is_array($payload) && ($payload['column'] ?? null) === $column
                && ($payload['direction'] ?? null) === $direction && array_key_exists('value', $payload)
                && ($payload['value'] === null || is_scalar($payload['value']))) {
                $key = $payload['key'] ?? null;
                if (is_int($key) || (is_string($key) && $key !== '' && (! $integerKey || ctype_digit($key)))) {
                    return [$payload['value'], $key];
                }
            }

            // Existing links carry a numeric key after the last separator.
            if ($integerKey && ($separator = strrpos($decoded, '|')) !== false) {
                $key = substr($decoded, $separator + 1);
                if (ctype_digit($key)) {
                    return [substr($decoded, 0, $separator), $key];
                }
            }
        }

        throw new InvalidArgumentException('Invalid cursor format.');
    }

    private function resolveSort(?string $sort, array $sortable, string $key): array
    {
        if (! $sort) {
            return [$key, 'asc'];
        }

        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = $direction === 'desc' ? substr($sort, 1) : $sort;
        if (! in_array($column, $sortable, true)) {
            throw new InvalidArgumentException("Sort field [{$column}] is not allowed.");
        }

        return [$column, $direction];
    }
}
