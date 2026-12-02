<?php

declare(strict_types=1);

namespace Panelume\Imports;

use RuntimeException;

/**
 * Writes the failed-row CSV: the original CSV columns plus the 1-based data
 * row number and a JSON-encoded error map, consumable by any spreadsheet.
 */
final class FailedRowCsvWriter
{
    /**
     * @param  iterable<array{row: int, record: array<string, mixed>, errors: array<string, list<string>>}>  $failedRows
     * @param  list<string>  $headers
     * @return resource|null
     */
    public function prepare(iterable $failedRows, array $headers)
    {
        $handle = tmpfile();
        if ($handle === false) {
            throw new RuntimeException('Could not open a temporary failed-row report.');
        }

        try {
            $this->writeLine($handle, array_merge(['row'], $headers, ['_errors']));
            $hasFailures = false;
            foreach ($failedRows as $failed) {
                $hasFailures = true;
                $line = [$failed['row']];
                foreach ($headers as $header) {
                    $line[] = $failed['record'][$header] ?? '';
                }
                $line[] = json_encode($failed['errors'], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
                $this->writeLine($handle, $line);
            }

            if ($hasFailures) {
                if (! rewind($handle)) {
                    throw new RuntimeException('Could not rewind the failed-row report.');
                }

                return $handle;
            }
        } catch (\Throwable $exception) {
            fclose($handle);

            throw $exception;
        }

        fclose($handle);

        return null;
    }

    /** @param resource $handle */
    private function writeLine($handle, array $fields): void
    {
        if (fputcsv($handle, $fields, ',', '"', '\\') === false) {
            throw new RuntimeException('Could not write the failed-row report.');
        }
    }
}
