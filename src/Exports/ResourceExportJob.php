<?php

declare(strict_types=1);

namespace Panelume\Exports;

use Dompdf\Dompdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Panelume\Jobs\TrackedJob;
use Panelume\Resources\ResourceRegistry;
use Panelume\Tables\Query\ResolvedTableExportData;
use Panelume\Tables\Query\TablePdfExporter;
use Panelume\Tables\Query\TableQueryBuilder;
use Panelume\Tables\Query\TableXlsxExporter;
use Panelume\Tenancy\TenancyAdapter;
use Panelume\Tenancy\TenantQueryScope;

/**
 * Phase 15/20 — queued table export (CSV streams; XLSX/PDF build in the job).
 */
class ResourceExportJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use TrackedJob;

    public int $tries = 1;

    private const CHUNK = 500;

    public function __construct(
        private string $resourceSlug,
        private array $parameters,
        private string $disk,
        private string $path,
        private array $columnNames,
        private array $headers,
        private string $format,
        string $jobStatusId,
        ?int $userId = null,
        ?string $tenantId = null,
    ) {
        $this->jobStatusId = $jobStatusId;
        $this->jobUserId = $userId;
        $this->jobTenantId = $tenantId;
    }

    public function handle(ResourceRegistry $registry, TenantQueryScope $tenantScope): void
    {
        try {
            $resource = $registry->findBySlug($this->resourceSlug);

            if ($resource === null) {
                $this->markFailed("Resource [{$this->resourceSlug}] is no longer registered.");

                return;
            }

            if ($resource->tenantAware() && ($this->jobTenantId === null || $this->jobTenantId === ''
                || app(TenancyAdapter::class)->tenantId() !== $this->jobTenantId)) {
                throw new \RuntimeException('The export worker does not have the original tenant context.');
            }

            $query = (new TableQueryBuilder($resource->getTable(), resourceSlug: $resource->slug()))
                ->prepare(
                    $tenantScope->apply($resource, $resource->model()::query(), requireTenant: true),
                    $this->parameters,
                );

            $total = (int) (clone $query)->count();
            $written = 0;

            if ($this->format === 'csv') {
                $written = $this->writeCsv($query, $total);
            } else {
                $written = $this->writeBinaryFormat($query, $total);
            }

            $this->setOutputUrl("/api/{$this->resourceSlug}/export/{$this->jobStatusId}/download");
            $this->markCompleted("Exported {$written} rows.");
            $this->setMessage("Exported {$written} rows.");
        } catch (\Throwable $exception) {
            $this->markFailed($exception->getMessage());
        }
    }

    /** @param Builder $query */
    private function writeCsv($query, int $total): int
    {
        $written = 0;
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw new \RuntimeException('Unable to open export stream.');
        }

        try {
            fputcsv($stream, array_map(SpreadsheetCell::asText(...), $this->headers), escape: '');

            $query->lazy(self::CHUNK)->each(function ($record) use ($stream, &$written, $total): void {
                $row = [];
                foreach ($this->columnNames as $name) {
                    $row[] = SpreadsheetCell::asText(data_get($record, $name, '') ?? '');
                }
                fputcsv($stream, $row, escape: '');
                $written++;

                if ($total > 0 && ($written % self::CHUNK === 0 || $written === $total)) {
                    $this->updateProgress(
                        min(99, (int) floor(($written / max($total, 1)) * 99)),
                        "Exported {$written}/{$total}",
                    );
                }
            });

            rewind($stream);
            if (! Storage::disk($this->disk)->writeStream($this->path, $stream)) {
                throw new \RuntimeException('Unable to store the CSV export.');
            }
        } finally {
            fclose($stream);
        }

        return $written;
    }

    /** @param Builder $query */
    private function writeBinaryFormat($query, int $total): int
    {
        $written = 0;
        $rows = new Collection;

        $query->lazy(self::CHUNK)->each(function ($record) use ($rows, &$written, $total): void {
            $row = [];
            foreach ($this->columnNames as $name) {
                $value = $record->{$name} ?? '';
                $row[$name] = $value instanceof \DateTimeInterface
                    ? $value->format('Y-m-d H:i:s')
                    : $value;
            }
            $rows->push($row);
            $written++;

            if ($total > 0 && ($written % self::CHUNK === 0 || $written === $total)) {
                $this->updateProgress(
                    min(99, (int) floor(($written / max($total, 1)) * 99)),
                    "Exported {$written}/{$total}",
                );
            }
        });

        $exportData = new ResolvedTableExportData($this->headers, $this->columnNames, $rows);
        $binary = $this->format === 'xlsx'
            ? (new TableXlsxExporter)->buildXlsx($exportData)
            : $this->buildPdf($exportData);

        Storage::disk($this->disk)->put($this->path, $binary);

        return $written;
    }

    private function buildPdf(ResolvedTableExportData $exportData): string
    {
        if (! TablePdfExporter::isAvailable()) {
            throw new \RuntimeException('PDF export requires dompdf/dompdf or barryvdh/laravel-dompdf.');
        }

        $html = (new TablePdfExporter)->buildHtml($exportData, $this->resourceSlug);
        $dompdf = new Dompdf;
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return (string) $dompdf->output();
    }
}
