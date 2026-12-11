<?php

declare(strict_types=1);

namespace Panelume\Exports;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Panelume\Models\JobStatus;
use Panelume\Resources\Resource;
use Panelume\Tables\Query\TablePdfExporter;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Phase 15/20 — starts a queued table export (csv | xlsx | pdf).
 */
class ExportRequestHandler
{
    public const FORMATS = ['csv', 'xlsx', 'pdf'];

    /**
     * @param  array<string, mixed>  $parameters  table query params (search/sort/filter)
     * @return array{success: bool, message: string, jobId: string, downloadUrl: string}
     */
    public function start(
        Resource $resource,
        array $parameters,
        ?int $userId,
        ?string $tenantId,
        string $format = 'csv',
    ): array {
        $format = strtolower($format);
        if (! in_array($format, self::FORMATS, true)) {
            throw new InvalidArgumentException("Export format [{$format}] is not supported.");
        }

        if ($format === 'pdf' && ! TablePdfExporter::isAvailable()) {
            throw new NotFoundHttpException('PDF export requires dompdf/dompdf or barryvdh/laravel-dompdf.');
        }

        $jobId = (string) Str::uuid();
        $disk = (string) config('fastpanel.export.disk', 'local');
        $path = "fastpanel-exports/{$resource->slug()}-{$jobId}.{$format}";

        $table = $resource->getTable();
        $columns = $table->toSchema()['columns'] ?? [];
        $headers = array_map(
            fn (array $column): string => (string) ($column['label'] ?? $column['name']),
            $columns,
        );
        $columnNames = array_map(
            fn (array $column): string => (string) $column['name'],
            $columns,
        );

        $this->createJobStatus($jobId, $tenantId, $format, $userId);

        ResourceExportJob::dispatch(
            $resource->slug(),
            $parameters,
            $disk,
            $path,
            $columnNames,
            $headers,
            $format,
            $jobId,
            $userId,
            $tenantId,
        );

        return [
            'success' => true,
            'message' => 'Export started.',
            'jobId' => $jobId,
            'format' => $format,
            'downloadUrl' => "/api/{$resource->slug()}/export/{$jobId}/download",
        ];
    }

    public function downloadPath(string $resourceSlug, string $jobId): string
    {
        foreach (self::FORMATS as $format) {
            $path = "fastpanel-exports/{$resourceSlug}-{$jobId}.{$format}";
            if (Storage::disk((string) config('fastpanel.export.disk', 'local'))->exists($path)) {
                return $path;
            }
        }

        return "fastpanel-exports/{$resourceSlug}-{$jobId}.csv";
    }

    public function assertDownloadable(
        string $resourceSlug,
        string $jobId,
        ?int $requesterId = null,
        ?string $requesterTenantId = null,
    ): string {
        $disk = (string) config('fastpanel.export.disk', 'local');
        $path = $this->downloadPath($resourceSlug, $jobId);

        if (! Storage::disk($disk)->exists($path)) {
            throw new NotFoundHttpException('Export file not found.');
        }

        $modelClass = config('fastpanel.job_status_model', JobStatus::class);
        $status = $modelClass::query()->find($jobId);
        if ($status === null || (string) $status->getAttribute('status') !== 'completed') {
            throw new NotFoundHttpException('Export is not complete.');
        }

        $this->assertDownloadAccess($status, $requesterId, $requesterTenantId);

        return $path;
    }

    /**
     * Ownership: the requester must match the job owner when the job recorded
     * a user. Tenant: when both sides have a tenant id, they must match.
     * Jobs created before user_id existed (null owner) remain downloadable by
     * any authorized viewAny principal for that resource — documented legacy window.
     *
     * @param  JobStatus|object  $status
     */
    private function assertDownloadAccess(object $status, ?int $requesterId, ?string $requesterTenantId): void
    {
        $ownerId = $status->getAttribute('user_id');
        if ($ownerId !== null && $requesterId !== null && (int) $ownerId !== $requesterId) {
            throw new NotFoundHttpException('Export file not found.');
        }

        $jobTenant = $status->getAttribute('tenant_id');
        if ($jobTenant !== null && $requesterTenantId !== null && (string) $jobTenant !== (string) $requesterTenantId) {
            throw new NotFoundHttpException('Export file not found.');
        }
    }

    private function createJobStatus(string $jobId, ?string $tenantId, string $format, ?int $userId): void
    {
        $modelClass = config('fastpanel.job_status_model', JobStatus::class);
        $attributes = [
            'id' => $jobId,
            'name' => "resource-export-{$format}",
            'status' => 'pending',
            'progress' => 0,
            'started_at' => now(),
        ];

        $model = new $modelClass;
        if (Schema::hasColumn($model->getTable(), 'tenant_id')) {
            $attributes['tenant_id'] = $tenantId;
        }
        if (Schema::hasColumn($model->getTable(), 'user_id')) {
            $attributes['user_id'] = $userId;
        }

        $modelClass::create($attributes);
    }
}
