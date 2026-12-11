<?php

declare(strict_types=1);

namespace Panelume\Imports;

use Generator;
use InvalidArgumentException;
use RuntimeException;

class CsvReader
{
    public const MAX_ROWS = 10000;

    public const MAX_RECORD_BYTES = 65536;

    public const MAX_COLUMNS = 256;

    /** @param resource $stream */
    public function headers($stream, string $delimiter): array
    {
        if (strlen($delimiter) !== 1 || str_contains("\r\n\0\"", $delimiter)) {
            throw new InvalidArgumentException('The CSV delimiter must be a single byte other than a quote or line break.');
        }

        $prefix = fread($stream, 3);
        if ($prefix !== "\xEF\xBB\xBF") {
            rewind($stream);
        }

        while (($record = $this->record($stream, $delimiter)) !== null) {
            if (trim($record) !== '') {
                return array_map(static fn (?string $header): string => trim((string) $header), $this->parse($record, $delimiter));
            }
        }

        throw new InvalidArgumentException('The CSV file has no header row.');
    }

    /**
     * @param  resource  $stream
     * @return Generator<int, array<string, string|null>>
     */
    public function rows($stream, array $headers, string $delimiter): Generator
    {
        $number = 0;
        while (($record = $this->record($stream, $delimiter)) !== null) {
            $values = $this->parse($record, $delimiter);
            if (trim(implode('', $values)) === '') {
                continue;
            }

            if (++$number > self::MAX_ROWS) {
                throw new InvalidArgumentException('The CSV file exceeds the 10000-row limit.');
            }

            $row = [];
            foreach ($headers as $index => $header) {
                $row[$header] = $values[$index] ?? null;
            }

            yield $number => $row;
        }
    }

    /** Compatibility entry point for callers that already have a string. */
    public function read(string $content, string $delimiter = ','): CsvSnapshot
    {
        $stream = tmpfile();
        if ($stream === false) {
            throw new RuntimeException('Could not open a temporary CSV file.');
        }

        try {
            fwrite($stream, $content);
            rewind($stream);
            $headers = $this->headers($stream, $delimiter);

            return new CsvSnapshot($headers, iterator_to_array($this->rows($stream, $headers, $delimiter), false));
        } finally {
            fclose($stream);
        }
    }

    /** @param resource $stream */
    private function record($stream, string $delimiter): ?string
    {
        $record = '';
        $quoted = false;
        $atFieldStart = true;

        // Read at most one bounded logical record before asking PHP to parse it.
        // Native fgetcsv length limits alone can split records or read past a quote.
        while (($line = fgets($stream, self::MAX_RECORD_BYTES - strlen($record) + 2)) !== false) {
            $record .= $line;
            if (strlen($record) > self::MAX_RECORD_BYTES) {
                throw new InvalidArgumentException('A CSV record exceeds the 64 KiB limit.');
            }

            $length = strlen($line);
            for ($i = 0; $i < $length; $i++) {
                $byte = $line[$i];
                if ($quoted) {
                    $next = $line[$i + 1] ?? '';
                    if (($byte === '"' || $byte === '\\') && $next === '"') {
                        $i++;
                    } elseif ($byte === '"') {
                        $quoted = false;
                    }
                } elseif ($byte === $delimiter) {
                    $atFieldStart = true;
                } elseif ($atFieldStart && $byte === '"') {
                    $quoted = true;
                    $atFieldStart = false;
                } elseif (! str_contains(" \t\v\f\r\n", $byte)) {
                    $atFieldStart = false;
                }
            }

            if (! $quoted) {
                return $record;
            }
        }

        if (! feof($stream)) {
            throw new RuntimeException('Could not read the CSV file.');
        }
        if ($quoted) {
            throw new InvalidArgumentException('The CSV file contains an unterminated quoted field.');
        }

        return null;
    }

    private function parse(string $record, string $delimiter): array
    {
        $values = str_getcsv(rtrim($record, "\r\n"), $delimiter, '"', '\\');
        if (count($values) > self::MAX_COLUMNS) {
            throw new InvalidArgumentException('A CSV record exceeds the 256-column limit.');
        }

        return $values;
    }
}
