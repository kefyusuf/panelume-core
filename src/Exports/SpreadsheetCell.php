<?php

declare(strict_types=1);

namespace Panelume\Exports;

final class SpreadsheetCell
{
    public static function asText(mixed $value): mixed
    {
        if (is_string($value) && preg_match('/\A *[=+@\-\t\r\n]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
