<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Panelume\Resources\ResourceCsvExportHandler;
use Panelume\Resources\ResourceRegistry;
use Panelume\Resources\ResourceRequestResolver;
use Panelume\Resources\ResourceTableExportHandler;
use Panelume\Tables\Query\TablePdfExporter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DataExportController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private ResourceRegistry $registry,
        private ?ResourceRequestResolver $resourceRequestResolver = null,
        private ?ResourceCsvExportHandler $resourceCsvExportHandler = null,
        private ?ResourceTableExportHandler $resourceTableExportHandler = null,
    ) {
        $this->resourceRequestResolver ??= new ResourceRequestResolver($this->registry);
        $this->resourceCsvExportHandler ??= new ResourceCsvExportHandler(
            $this->resourceRequestResolver,
        );
        $this->resourceTableExportHandler ??= new ResourceTableExportHandler(
            $this->resourceRequestResolver,
        );
    }

    public function csv(string $resource): StreamedResponse|JsonResponse
    {
        return $this->export($resource, 'csv');
    }

    public function pdf(string $resource): StreamedResponse|JsonResponse
    {
        return $this->export($resource, 'pdf');
    }

    public function docx(string $resource): StreamedResponse|JsonResponse
    {
        return $this->export($resource, 'docx');
    }

    public function xlsx(string $resource): StreamedResponse|JsonResponse
    {
        return $this->export($resource, 'xlsx');
    }

    private function export(string $resource, string $format): StreamedResponse|JsonResponse
    {
        $found = $this->resourceRequestResolver->resolveResource($resource);
        $this->authorize('viewAny', $found->model());

        return match ($format) {
            'csv' => $this->resourceCsvExportHandler->export($resource, request()->all()),
            'xlsx' => $this->resourceTableExportHandler->xlsx($resource, request()->all()),
            'pdf' => TablePdfExporter::isAvailable()
                ? $this->resourceTableExportHandler->pdf($resource, request()->all())
                : $this->unavailable('pdf', 'barryvdh/laravel-dompdf'),
            default => $this->unavailable($format, 'phpoffice/phpword'),
        };
    }

    private function unavailable(string $format, string $package): JsonResponse
    {
        return response()->json([
            'message' => "Export format [{$format}] is not available. Install the suggested package for this format.",
            'suggested_package' => $package,
        ], 501);
    }
}
