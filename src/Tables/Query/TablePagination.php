<?php

declare(strict_types=1);

namespace Panelume\Tables\Query;

final class TablePagination
{
    public static function perPage(mixed $value): int
    {
        $requested = is_scalar($value) ? (int) $value : 15;
        $maximum = max(1, (int) config('fastpanel.pagination.max_per_page', 100));

        return min(max(1, $requested), $maximum);
    }
}
