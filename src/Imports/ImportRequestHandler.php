<?php

declare(strict_types=1);

namespace Panelume\Imports;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Panelume\Models\JobStatus;
use Panelume\Resources\Resource as ResourceDefinition;
use Panelume\Resources\ResourceInputRulesBuilder;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Phase 11 — request-side CSV import logic: zero-side-effect preview
 * (dry-run validation) and queued start. Row validation reuses the exact
 * rules of the REST create path (ResourceInputRulesBuilder), so a row that
 * passes preview is created through ResourceOperations by the job.
 */
class ImportRequestHandler
{
    public function __construct(
        private ?CsvReader $csvReader = null,
        private ?ResourceInputRulesBuilder $inputRulesBuilder = null,
    ) {
        $this->csvReader ??= new CsvReader;
        $this->inputRulesBuilder ??= new ResourceInputRulesBuilder;
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ValidationException on missing/invalid file or unusable CSV
     */
    public function preview(ResourceDefinition $resource, ?UploadedFile $file, ?string $mappingJson, ?string $optionsJson): array
    {
        $this->ensureImportable($resource);
        $options = $this->decode($optionsJson);
        $delimiter = (string) ($options['delimiter'] ?? ',');
        $errorLimit = max(0, (int) config('fastpanel.import.max_errors', 100));
        $maxErrors = max(0, min($errorLimit, (int) ($options['max_errors'] ?? $errorLimit)));

        $fields = $this->importableFields($resource);

        $rules = $this->inputRulesBuilder->build($resource);
        $errors = [];
        $valid = 0;
        $total = 0;
        $preview = [];

        $stream = $this->openUpload($file, $this->maxSizeKb());
        try {
            $headers = $this->csvReader->headers($stream, $delimiter);
            $mapping = $this->resolveMapping($mappingJson, $headers, $fields);
            foreach ($this->csvReader->rows($stream, $headers, $delimiter) as $total => $row) {
                $record = ImportMapping::apply($mapping, $row);
                $validator = Validator::make($record, $rules);
                if ($validator->fails()) {
                    if (count($errors) < $maxErrors) {
                        $errors[] = ['row' => $total, 'errors' => $validator->errors()->toArray()];
                    }

                    continue;
                }

                $valid++;
                if (count($preview) < 5) {
                    $preview[] = $validator->validated();
                }
            }
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['file' => [$exception->getMessage()]]);
        } finally {
            fclose($stream);
        }

        return [
            'columns' => $headers,
            'fields' => $fields,
            'suggested_mapping' => ImportMapping::suggest($headers, $fields),
            'mapping' => $mapping,
            'total_rows' => $total,
            'valid_rows' => $valid,
            'errors' => $errors,
            'preview' => $preview,
        ];
    }

    /**
     * Persists the CSV, creates the tracked job status and dispatches the import job.
     *
     * @return array{success: bool, message: string, jobId: string}
     *
     * @throws ValidationException
     */
    public function start(
        ResourceDefinition $resource,
        ?UploadedFile $file,
        ?string $mappingJson,
        ?string $optionsJson,
        ?int $userId,
        ?string $tenantId,
        ?string $panelId = null,
    ): array {
        $this->ensureImportable($resource);
        $options = $this->normalizeOptions($resource, $this->decode($optionsJson));
        $delimiter = (string) ($options['delimiter'] ?? ',');

        $jobId = (string) Str::uuid();
        $disk = (string) config('fastpanel.import.disk', 'local');
        $path = "fastpanel-imports/{$jobId}.csv";
        $maxSizeKb = $this->maxSizeKb();
        $stream = $this->openUpload($file, $maxSizeKb);
        try {
            $headers = $this->csvReader->headers($stream, $delimiter);
            iterator_count($this->csvReader->rows($stream, $headers, $delimiter));
            $mapping = $this->resolveMapping($mappingJson, $headers, $this->importableFields($resource));

            rewind($stream);
            $hash = hash_init('sha256');
            hash_update_stream($hash, $stream);
            $options['source_sha256'] = hash_final($hash);
            $options['max_size_kb'] = $maxSizeKb;
            rewind($stream);
            if (! Storage::disk($disk)->put($path, $stream)) {
                throw new \RuntimeException('Could not store the import source.');
            }
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['file' => [$exception->getMessage()]]);
        } finally {
            fclose($stream);
        }

        $this->createJobStatus($jobId, $resource->slug(), $userId, $tenantId, $panelId);

        ResourceImportJob::dispatch(
            $resource->slug(),
            $disk,
            $path,
            $mapping,
            $options,
            $jobId,
            $userId,
            $tenantId,
        );

        return ['success' => true, 'message' => 'Import started.', 'jobId' => $jobId];
    }

    /**
     * Phase 16 — validate mode against the table's allowed import modes and
     * pin unique_columns from the resource declaration (never client-trusted alone).
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    private function normalizeOptions(ResourceDefinition $resource, array $options): array
    {
        $table = $resource->getTable();
        $allowedModes = $table->importModes();
        $mode = strtolower((string) ($options['mode'] ?? 'create'));

        if (! in_array($mode, $allowedModes, true)) {
            throw ValidationException::withMessages([
                'mode' => ["Import mode [{$mode}] is not allowed for this resource."],
            ]);
        }

        $options['mode'] = $mode;

        if (in_array($mode, ['update', 'upsert'], true)) {
            $unique = $table->getImportUniqueColumns();
            if ($unique === []) {
                throw ValidationException::withMessages([
                    'mode' => ['Update/upsert import requires importUniqueColumns() on the table.'],
                ]);
            }
            $options['unique_columns'] = $unique;
        }

        return $options;
    }

    public function isImportable(ResourceDefinition $resource): bool
    {
        return $resource->getTable()->isImportable();
    }

    public function assertFailedRowsAccess(
        ResourceDefinition $resource,
        string $jobId,
        ?int $userId,
        ?string $tenantId,
        ?string $panelId,
    ): void {
        if ($userId === null || ! Str::isUuid($jobId)) {
            throw new NotFoundHttpException('No failed rows recorded for this import.');
        }

        $modelClass = config('fastpanel.job_status_model', JobStatus::class);
        $job = $modelClass::query()->whereKey($jobId)->first();
        $ownership = $job?->getAttributes() ?? [];
        if (! array_key_exists('tenant_id', $ownership) || ! array_key_exists('panel_id', $ownership)
            || ($ownership['name'] ?? null) !== 'resource-import'
            || ($ownership['status'] ?? null) !== 'completed'
            || ($ownership['resource_slug'] ?? null) !== $resource->slug()
            || (string) ($ownership['user_id'] ?? null) !== (string) $userId
            || $ownership['tenant_id'] !== $tenantId
            || $ownership['panel_id'] !== $panelId
        ) {
            throw new NotFoundHttpException('No failed rows recorded for this import.');
        }
    }

    private function createJobStatus(
        string $jobId,
        string $resourceSlug,
        ?int $userId,
        ?string $tenantId,
        ?string $panelId,
    ): void {
        $modelClass = config('fastpanel.job_status_model', JobStatus::class);
        $attributes = [
            'id' => $jobId,
            'name' => 'resource-import',
            'status' => 'pending',
            'progress' => 0,
            'started_at' => now(),
        ];

        $model = new $modelClass;
        $columns = $model->getConnection()->getSchemaBuilder()->getColumnListing($model->getTable());
        $ownership = [
            'resource_slug' => $resourceSlug,
            'user_id' => $userId,
            'tenant_id' => $tenantId,
            'panel_id' => $panelId,
        ];

        $modelClass::create($attributes + array_intersect_key($ownership, array_flip($columns)));
    }

    private function ensureImportable(ResourceDefinition $resource): void
    {
        if (! $resource->getTable()->isImportable()) {
            throw new NotFoundHttpException('Panelume import is not enabled for this resource.');
        }
    }

    private function maxSizeKb(): int
    {
        return max(1, (int) config('fastpanel.import.max_size_kb', 10240));
    }

    /** @return resource */
    private function openUpload(?UploadedFile $file, int $maxSizeKb)
    {
        Validator::validate(
            ['file' => $file],
            ['file' => "required|file|mimes:csv,txt|max:{$maxSizeKb}"],
            ['file.required' => 'A CSV file is required.', 'file.mimes' => 'The import file must be a CSV.'],
        );

        $stream = fopen($file->getPathname(), 'rb');
        if ($stream === false) {
            throw ValidationException::withMessages(['file' => ['Could not read the uploaded CSV.']]);
        }

        return $stream;
    }

    /** @return list<string> */
    private function importableFields(ResourceDefinition $resource): array
    {
        $form = $resource->getForm();

        if ($form === null) {
            throw ValidationException::withMessages([
                'file' => ['This resource has no form fields to import into.'],
            ]);
        }

        $fields = [];
        foreach ($form->toSchema()['fields'] as $field) {
            if (isset($field['name']) && is_string($field['name'])) {
                $fields[] = $field['name'];
            }
        }

        return $fields;
    }

    private function decode(?string $json): array
    {
        if ($json === null || trim($json) === '') {
            return [];
        }

        $decoded = json_decode($json, true);

        if (! is_array($decoded)) {
            throw ValidationException::withMessages(['mapping' => ['Invalid JSON payload.']]);
        }

        return $decoded;
    }

    /**
     * Explicit mapping wins; an absent OR empty mapping falls back to the
     * header-based suggestion (a client that sends "{}" means "auto-map").
     *
     * @param  list<string>  $fields
     * @return array<string, string>
     */
    private function resolveMapping(?string $mappingJson, array $headers, array $fields): array
    {
        if ($mappingJson !== null && trim($mappingJson) !== '') {
            $decoded = $this->decode($mappingJson);

            if ($decoded !== []) {
                return $decoded;
            }
        }

        return ImportMapping::suggest($headers, $fields);
    }
}
