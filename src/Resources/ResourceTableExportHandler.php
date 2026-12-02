<?php

declare(strict_types=1);

namespace Panelume\Resources;

use Panelume\Tables\Query\TablePdfExporter;
use Panelume\Tables\Query\TableXlsxExporter;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Phase 19 — XLSX (always) and PDF (when Dompdf is installed) table exports.
 */
class ResourceTableExportHandler
{
    public function __construct(
        private ResourceRequestResolver $resourceRequestResolver,
        private ?TableXlsxExporter $xlsxExporter = null,
        private ?TablePdfExporter $pdfExporter = null,
    ) {
        $this->xlsxExporter ??= new TableXlsxExporter;
        $this->pdfExporter ??= new TablePdfExporter;
    }

    public function xlsx(string $resource, array $parameters): StreamedResponse
    {
        $resolved = $this->resourceRequestResolver->resolveResource($resource);

        return $this->xlsxExporter->export(
            $resolved,
            $this->exportParameters($parameters),
            "{$resource}.xlsx",
        );
    }

    public function pdf(string $resource, array $parameters): StreamedResponse
    {
        $resolved = $this->resourceRequestResolver->resolveResource($resource);

        return $this->pdfExporter->export(
            $resolved,
            $this->exportParameters($parameters),
            "{$resource}.pdf",
        );
    }

    /** @return array<string, mixed> */
    private function exportParameters(array $parameters): array
    {
        return array_intersect_key($parameters, array_flip([
            'search',
            'sort',
            'filter',
            'filters',
        ]));
    }
}
