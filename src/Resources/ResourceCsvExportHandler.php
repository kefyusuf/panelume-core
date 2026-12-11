<?php

declare(strict_types=1);

namespace Panelume\Resources;

use Panelume\Tables\Query\TableCsvExporter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResourceCsvExportHandler
{
    public function __construct(
        private ResourceRequestResolver $resourceRequestResolver,
        private ?TableCsvExporter $tableCsvExporter = null,
    ) {
        $this->tableCsvExporter ??= new TableCsvExporter;
    }

    public function export(string $resource, array $parameters): StreamedResponse
    {
        $resolvedResource = $this->resourceRequestResolver->resolveResource($resource);

        return $this->tableCsvExporter->export(
            $resolvedResource,
            $this->exportParameters($parameters),
            "{$resource}.csv",
        );
    }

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
