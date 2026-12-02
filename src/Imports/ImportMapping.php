<?php

declare(strict_types=1);

namespace Panelume\Imports;

/**
 * Maps CSV columns onto resource form fields. Mapping keys are the raw CSV
 * header names; values are resource field names.
 */
final class ImportMapping
{
    /**
     * Exact-match suggestion after normalizing case and separator characters.
     *
     * @param  list<string>  $headers
     * @param  list<string>  $fields
     * @return array<string, string>
     */
    public static function suggest(array $headers, array $fields): array
    {
        $normalizedFields = [];
        foreach ($fields as $field) {
            $normalizedFields[self::normalize($field)] = $field;
        }

        $mapping = [];
        foreach ($headers as $header) {
            $key = self::normalize($header);
            if (isset($normalizedFields[$key])) {
                $mapping[$header] = $normalizedFields[$key];
            }
        }

        return $mapping;
    }

    /**
     * Projects one CSV row onto the mapped field names; unmapped columns are dropped.
     *
     * @param  array<string, string>  $mapping
     * @param  array<string, string|null>  $row
     * @return array<string, string|null>
     */
    public static function apply(array $mapping, array $row): array
    {
        $record = [];
        foreach ($mapping as $csvColumn => $field) {
            if (array_key_exists($csvColumn, $row)) {
                $record[$field] = $row[$csvColumn];
            }
        }

        return $record;
    }

    private static function normalize(string $value): string
    {
        return (string) preg_replace('/[^a-z0-9]/', '', strtolower(trim($value)));
    }
}
