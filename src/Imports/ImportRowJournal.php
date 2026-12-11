<?php

declare(strict_types=1);

namespace Panelume\Imports;

use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class ImportRowJournal
{
    public function __construct(private Connection $connection, private string $importId) {}

    public function verifySource(string $digest): void
    {
        $this->claim(0, 'source', $digest);
        $original = $this->row(0)->useWritePdo()->value('detail');

        if (! is_string($original) || ! hash_equals($original, $digest)) {
            throw new RuntimeException('The import source has changed.');
        }
    }

    /**
     * Commit the resource write and its outcome on the same connection.
     *
     * @param  Closure(): string  $operation
     * @return array{outcome: string, errors: ?array}
     */
    public function record(int $number, Closure $operation): array
    {
        return $this->connection->transaction(function () use ($number, $operation): array {
            if (! $this->claim($number, 'pending')) {
                $row = $this->row($number)->first(['outcome', 'detail']);
                if ($row === null || ! in_array($row->outcome, ['created', 'updated', 'failed'], true)) {
                    throw new RuntimeException('The import row checkpoint is incomplete.');
                }

                return [
                    'outcome' => $row->outcome,
                    'errors' => $row->detail === null ? null : json_decode($row->detail, true, flags: JSON_THROW_ON_ERROR),
                ];
            }

            try {
                // The savepoint also protects row writes done through a named connection.
                $outcome = $this->connection->transaction($operation);
                $errors = null;
            } catch (ValidationException $exception) {
                $outcome = 'failed';
                $errors = $exception->errors();
            }

            $this->row($number)->update([
                'outcome' => $outcome,
                'detail' => $errors === null
                    ? null
                    : json_encode($errors, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE),
            ]);

            return ['outcome' => $outcome, 'errors' => $errors];
        });
    }

    private function claim(int $number, string $outcome, ?string $detail = null): bool
    {
        return $this->connection->table('fastpanel_import_rows')->insertOrIgnore([
            'import_id' => $this->importId,
            'row_number' => $number,
            'outcome' => $outcome,
            'detail' => $detail,
            'created_at' => now(),
        ]) === 1;
    }

    private function row(int $number): Builder
    {
        return $this->connection->table('fastpanel_import_rows')
            ->where('import_id', $this->importId)
            ->where('row_number', $number);
    }
}
