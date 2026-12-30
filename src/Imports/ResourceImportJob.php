<?php

declare(strict_types=1);

namespace Panelume\Imports;

use Generator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Panelume\Jobs\TrackedJob;
use Panelume\Resources\Resource as ResourceDefinition;
use Panelume\Resources\ResourceInputRulesBuilder;
use Panelume\Resources\ResourceOperations;
use Panelume\Resources\ResourceRegistry;
use Panelume\Tenancy\TenancyAdapter;
use Panelume\Tenancy\TenantQueryScope;
use RuntimeException;

/**
 * Phase 11 — queued CSV import. Creates one record per row through
 * ResourceOperations (identical validation, hooks, events and transactions
 * as the REST create path); failed rows are collected into a downloadable CSV
 * whose URL lands in the tracked job status (output_url).
 */
class ResourceImportJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use TrackedJob;

    public int $tries = 1;

    private bool $checkpointed = false;

    public function __construct(
        private string $resourceSlug,
        private string $disk,
        private string $path,
        private array $mapping,
        private array $options,
        string $jobStatusId,
        ?int $userId = null,
        ?string $tenantId = null,
    ) {
        $this->jobStatusId = $jobStatusId;
        $this->jobUserId = $userId;
        $this->jobTenantId = $tenantId;
        $this->checkpointed = true;
    }

    public function handle(
        ResourceOperations $operations,
        ResourceInputRulesBuilder $rulesBuilder,
        ResourceRegistry $registry,
        TenantQueryScope $tenantScope,
    ): void {
        $status = $this->getJobStatusModel()->whereKey($this->jobStatusId)->useWritePdo()->value('status');
        if ($status === 'completed') {
            return;
        }
        if ($status === null || ! $this->checkpointed) {
            throw new RuntimeException('This import has no reliable checkpoint. Reconcile it before starting a new import.');
        }

        $resource = $registry->findBySlug($this->resourceSlug);
        if ($resource === null) {
            throw new RuntimeException("Resource [{$this->resourceSlug}] is no longer registered.");
        }
        if ($resource->tenantAware() && ($this->jobTenantId === null || $this->jobTenantId === ''
            || app(TenancyAdapter::class)->tenantId() !== $this->jobTenantId)) {
            throw new RuntimeException('The import worker does not have the original tenant context.');
        }

        [$stream, $digest] = $this->openVerifiedSource();
        $report = null;
        try {
            $reader = new CsvReader;
            $delimiter = (string) ($this->options['delimiter'] ?? ',');
            $headers = $reader->headers($stream, $delimiter);
            $total = iterator_count($reader->rows($stream, $headers, $delimiter));

            rewind($stream);
            $reader->headers($stream, $delimiter);
            $rows = $reader->rows($stream, $headers, $delimiter);

            $modelClass = $resource->model();
            $journal = new ImportRowJournal((new $modelClass)->getConnection(), $this->jobStatusId);
            $journal->verifySource($digest);
            $mode = (string) ($this->options['mode'] ?? 'create');
            $failures = $this->importRows($rows, $total, $journal, $operations, $resource, $tenantScope, $mode);
            $report = (new FailedRowCsvWriter)->prepare($failures, $headers);
            $counts = $failures->getReturn();
            $summary = $mode === 'create'
                ? "Imported {$counts['created']} rows"
                : "Imported {$counts['created']} created, {$counts['updated']} updated";
            $summary .= $report === null ? '.' : ", {$counts['failed']} failed.";

            $completed = $this->updateIfIncomplete(function () use ($report, $summary): void {
                if ($report !== null) {
                    if (! Storage::disk($this->disk)->put($this->failedRowsPath(), $report)) {
                        throw new RuntimeException('Could not store the failed-row report.');
                    }
                    $this->setOutputUrl("/api/{$this->resourceSlug}/import/{$this->jobStatusId}/failed-rows");
                }

                $this->getJobStatusModel()->whereKey($this->jobStatusId)->update([
                    'message' => $summary,
                    'error_message' => null,
                ]);
                $this->markCompleted($summary);
            });

            if ($completed) {
                Storage::disk($this->disk)->delete($this->path);
            }
        } finally {
            if ($report !== null) {
                fclose($report);
            }
            fclose($stream);
        }
    }

    public function displayName(): string
    {
        return self::class." [{$this->jobStatusId}]";
    }

    public function failed(?\Throwable $exception): void
    {
        $message = $this->checkpointed
            ? 'Import stopped. Inspect the failed queue job before retrying.'
            : 'This import predates row checkpoints and requires manual reconciliation.';
        $this->updateIfIncomplete(fn () => $this->markFailed($message));
    }

    private function updateIfIncomplete(\Closure $operation): bool
    {
        $query = $this->getJobStatusModel()->whereKey($this->jobStatusId);
        $connection = $query->getModel()->getConnection();

        return $connection->transaction(function () use ($query, $connection, $operation): bool {
            if ($connection->getDriverName() === 'sqlite') {
                // SQLite ignores SELECT FOR UPDATE. Acquire its write lock before publishing.
                (clone $query)->where('status', '!=', 'completed')->toBase()->update(['status' => $connection->raw('status')]);
            }

            $status = $query->lockForUpdate()->value('status');
            if ($status === null || $status === 'completed') {
                return false;
            }

            $operation();

            return true;
        });
    }

    private function importRows(
        iterable $rows,
        int $total,
        ImportRowJournal $journal,
        ResourceOperations $operations,
        ResourceDefinition $resource,
        TenantQueryScope $tenantScope,
        string $mode,
    ): Generator {
        $counts = ['created' => 0, 'updated' => 0, 'failed' => 0];
        $lastProgress = -1;
        $uniqueColumns = $this->normalizeUniqueColumns($this->options['unique_columns'] ?? []);

        foreach ($rows as $number => $row) {
            $result = $journal->record($number, fn () => $this->writeRow(
                $operations, $resource, $tenantScope, $mode, $uniqueColumns, ImportMapping::apply($this->mapping, $row),
            ));
            $counts[$result['outcome']]++;
            $progress = intdiv($number * 99, $total);
            if ($progress !== $lastProgress) {
                $this->updateIfIncomplete(fn () => $this->updateProgress($progress, "Imported {$counts['created']}/{$total}"));
                $lastProgress = $progress;
            }

            if ($result['outcome'] === 'failed') {
                yield ['row' => $number, 'record' => array_intersect_key($row, $this->mapping), 'errors' => $result['errors']];
            }
        }

        return $counts;
    }

    /** @return array{resource, string} */
    private function openVerifiedSource(): array
    {
        $source = Storage::disk($this->disk)->readStream($this->path);
        if (! is_resource($source)) {
            throw new RuntimeException('The import source is unavailable.');
        }

        $stream = tmpfile();
        if ($stream === false) {
            fclose($source);

            throw new RuntimeException('Could not open a temporary import file.');
        }

        try {
            $maxBytes = max(1, (int) ($this->options['max_size_kb'] ?? config('fastpanel.import.max_size_kb', 10240))) * 1024;
            $bytes = stream_copy_to_stream($source, $stream, $maxBytes + 1);
            if ($bytes === false || $bytes > $maxBytes || fgetc($source) !== false || ! feof($source)) {
                throw new RuntimeException('The import source could not be read within its file size limit.');
            }

            rewind($stream);
            $hash = hash_init('sha256');
            hash_update_stream($hash, $stream);
            $digest = hash_final($hash);
            if (isset($this->options['source_sha256']) && ! hash_equals($this->options['source_sha256'], $digest)) {
                throw new RuntimeException('The import source has changed.');
            }

            rewind($stream);

            return [$stream, $digest];
        } catch (\Throwable $exception) {
            fclose($stream);

            throw $exception;
        } finally {
            fclose($source);
        }
    }

    private function writeRow(
        ResourceOperations $operations,
        ResourceDefinition $resource,
        TenantQueryScope $tenantScope,
        string $mode,
        array $uniqueColumns,
        array $record,
    ): string {
        $existing = null;
        if (in_array($mode, ['update', 'upsert'], true) && $uniqueColumns !== []) {
            $existing = $this->findExisting($resource, $resource->model(), $record, $uniqueColumns, $tenantScope);
        }

        if ($mode === 'update' && $existing === null) {
            throw ValidationException::withMessages([
                'unique' => 'No existing row matches the unique key for this update.',
            ]);
        }

        if ($existing !== null) {
            $operations->update($resource, $existing, $record);

            return 'updated';
        }

        $operations->create($resource, $record);

        return 'created';
    }

    public function failedRowsPath(): string
    {
        return "fastpanel-imports/failed-{$this->jobStatusId}.csv";
    }

    /**
     * @param  list<string>|string|null  $value
     * @return list<string>
     */
    private function normalizeUniqueColumns(mixed $value): array
    {
        if (is_string($value) && $value !== '') {
            return [$value];
        }

        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter(array_map('strval', $value), fn (string $c) => $c !== ''));
    }

    /**
     * Tenant-scoped unique-key lookup so upsert/update cannot cross tenants.
     *
     * @param  class-string  $modelClass
     * @param  array<string, mixed>  $record
     * @param  list<string>  $uniqueColumns
     */
    private function findExisting(
        ResourceDefinition $resource,
        string $modelClass,
        array $record,
        array $uniqueColumns,
        TenantQueryScope $tenantScope,
    ): ?Model {
        $query = $tenantScope->apply($resource, $modelClass::query());

        foreach ($uniqueColumns as $column) {
            if (! array_key_exists($column, $record)) {
                return null;
            }
            $query->where($column, $record[$column]);
        }

        return $query->first();
    }
}
