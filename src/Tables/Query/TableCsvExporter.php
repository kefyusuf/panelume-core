<?php

declare(strict_types=1);

namespace Panelume\Tables\Query;

use Panelume\Exports\SpreadsheetCell;
use Panelume\Resources\Resource;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TableCsvExporter
{
    public function __construct(
        private ?TableExportDataResolver $tableExportDataResolver = null,
    ) {
        $this->tableExportDataResolver ??= new TableExportDataResolver;
    }

    public function export(Resource $resource, array $parameters, string $filename): StreamedResponse
    {
        $exportData = $this->tableExportDataResolver->resolve($resource, $parameters, stream: true);

        $callback = function () use ($exportData): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, array_map(SpreadsheetCell::asText(...), $exportData->headers), escape: '');

            foreach ($exportData->records as $record) {
                $row = [];

                foreach ($exportData->columnNames as $name) {
                    $row[] = SpreadsheetCell::asText(data_get($record, $name, '') ?? '');
                }

                fputcsv($handle, $row, escape: '');
            }

            fclose($handle);
        };

        return response()->streamDownload($callback, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
