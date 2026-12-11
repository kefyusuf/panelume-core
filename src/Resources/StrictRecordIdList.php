<?php

declare(strict_types=1);

namespace Panelume\Resources;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final class StrictRecordIdList
{
    /** @return list<string>|null */
    public static function normalize(mixed $ids, ?Model $model = null): ?array
    {
        if (! is_array($ids) || $ids === []) {
            return null;
        }

        $normalized = [];
        $numeric = $model === null || in_array($model->getKeyType(), ['int', 'integer'], true);
        foreach ($ids as $id) {
            if ((! is_int($id) && ! is_string($id)) || ($numeric
                ? filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false
                    || preg_match('/\A[1-9][0-9]*\z/', (string) $id) !== 1
                : ! self::isValid($model, $id))) {
                return null;
            }

            $normalized[] = (string) $id;
        }

        return count(array_unique($normalized)) === count($normalized)
            ? $normalized
            : null;
    }

    public static function isValid(Model $model, mixed $id): bool
    {
        if ((! is_int($id) && ! is_string($id)) || $id === '' || str_contains((string) $id, "\0")) {
            return false;
        }
        if (in_array($model->getKeyType(), ['int', 'integer'], true)) {
            $key = (string) $id;
            if (preg_match('/\A-?[0-9]+\z/', $key) !== 1) {
                return false;
            }
            $negative = str_starts_with($key, '-');
            $digits = ltrim($negative ? substr($key, 1) : $key, '0');
            $canonical = $digits === '' ? '0' : ($negative ? '-'.$digits : $digits);

            return filter_var($canonical, FILTER_VALIDATE_INT) !== false;
        }
        if ($model->usesUniqueIds()) {
            try {
                $model->resolveRouteBindingQuery($model->newQuery(), $id, $model->getKeyName());
            } catch (ModelNotFoundException) {
                return false;
            }
        }

        return true;
    }
}
