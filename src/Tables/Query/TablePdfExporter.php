<?php

declare(strict_types=1);

namespace Panelume\Tables\Query;

use Dompdf\Dompdf;
use Panelume\Resources\Resource;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Phase 19 — PDF export via optional Dompdf (`dompdf/dompdf` or
 * `barryvdh/laravel-dompdf` which provides `Dompdf\Dompdf`). Controller
 * answers 501 when the class is not installed.
 */
class TablePdfExporter
{
    public function __construct(
        private ?TableExportDataResolver $tableExportDataResolver = null,
    ) {
        $this->tableExportDataResolver ??= new TableExportDataResolver;
    }

    public static function isAvailable(): bool
    {
        return class_exists(Dompdf::class);
    }

    public function export(Resource $resource, array $parameters, string $filename): StreamedResponse
    {
        if (! self::isAvailable()) {
            throw new \RuntimeException('PDF export requires barryvdh/laravel-dompdf or dompdf/dompdf.');
        }

        $exportData = $this->tableExportDataResolver->resolve($resource, $parameters);
        $html = $this->buildHtml($exportData, $filename);
        $binary = $this->renderPdf($html);

        return response()->streamDownload(function () use ($binary): void {
            echo $binary;
        }, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function buildHtml(ResolvedTableExportData $exportData, string $title): string
    {
        $headers = '';
        foreach ($exportData->headers as $header) {
            $headers .= '<th>'.e((string) $header).'</th>';
        }

        $rows = '';
        foreach ($exportData->records as $record) {
            $rows .= '<tr>';
            foreach ($exportData->columnNames as $name) {
                $value = is_array($record) ? ($record[$name] ?? '') : ($record->{$name} ?? '');
                $rows .= '<td>'.e(is_scalar($value) ? (string) $value : json_encode($value)).'</td>';
            }
            $rows .= '</tr>';
        }

        return '<!DOCTYPE html><html><head><meta charset="utf-8"><style>'
            .'body{font-family:DejaVu Sans,sans-serif;font-size:10px}'
            .'h1{font-size:14px;margin:0 0 12px}'
            .'table{width:100%;border-collapse:collapse}'
            .'th,td{border:1px solid #ccc;padding:4px 6px;text-align:left}'
            .'th{background:#f3f4f6}'
            .'</style></head><body>'
            .'<h1>'.e($title).'</h1>'
            .'<table><thead><tr>'.$headers.'</tr></thead><tbody>'.$rows.'</tbody></table>'
            .'</body></html>';
    }

    private function renderPdf(string $html): string
    {
        $dompdf = new Dompdf;
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return (string) $dompdf->output();
    }
}
