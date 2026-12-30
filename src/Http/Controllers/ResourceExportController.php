<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Panelume\Access\ExecutionContextHolder;
use Panelume\Exports\ExportRequestHandler;
use Panelume\Resources\Resource;
use Panelume\Resources\ResourceRegistry;
use Panelume\Tenancy\NullTenancyAdapter;
use Panelume\Tenancy\TenancyAdapter;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * P6 — queued CSV export start + download.
 */
class ResourceExportController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private ResourceRegistry $registry,
        private ?ExportRequestHandler $exportRequestHandler = null,
    ) {
        $this->exportRequestHandler ??= app(ExportRequestHandler::class);
    }

    /**
     * POST /api/{resource}/export/{format}/queue — format csv|xlsx|pdf.
     */
    public function start(string $resource, string $format = 'csv'): JsonResponse
    {
        $found = $this->resolve($resource);
        $this->authorizeViewAny($found);

        $params = array_intersect_key(request()->all(), array_flip([
            'search', 'sort', 'filter', 'filters',
        ]));

        try {
            $payload = $this->exportRequestHandler->start(
                $found,
                $params,
                $this->actorId(),
                $this->tenantId(),
                $format,
            );
        } catch (\InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (NotFoundHttpException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'suggested_package' => $format === 'pdf' ? 'barryvdh/laravel-dompdf' : null,
            ], 501);
        }

        return response()->json($payload, 202);
    }

    public function download(string $resource, string $job): StreamedResponse
    {
        $found = $this->resolve($resource);
        $this->authorizeViewAny($found);

        $disk = (string) config('fastpanel.export.disk', 'local');
        $path = $this->exportRequestHandler->assertDownloadable(
            $found->slug(),
            $job,
            $this->actorId(),
            $this->tenantId(),
        );
        $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'csv';
        $contentType = match ($ext) {
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'pdf' => 'application/pdf',
            default => 'text/csv',
        };

        return response()->streamDownload(
            function () use ($disk, $path): void {
                $stream = Storage::disk($disk)->readStream($path);
                if (! is_resource($stream)) {
                    throw new \RuntimeException('Unable to read the completed export.');
                }

                try {
                    fpassthru($stream);
                } finally {
                    fclose($stream);
                }
            },
            "{$found->slug()}-export-{$job}.{$ext}",
            ['Content-Type' => $contentType],
        );
    }

    private function resolve(string $resource): Resource
    {
        $found = $this->registry->findBySlug($resource);

        if ($found === null) {
            throw new NotFoundHttpException('Panelume resource not found.');
        }

        return $found;
    }

    private function authorizeViewAny(Resource $resource): void
    {
        $context = app()->bound(ExecutionContextHolder::class)
            ? app(ExecutionContextHolder::class)->inspect()
            : null;

        if ($context !== null) {
            return;
        }

        $this->authorize('viewAny', $resource->model());
    }

    private function actorId(): ?int
    {
        $context = app()->bound(ExecutionContextHolder::class)
            ? app(ExecutionContextHolder::class)->inspect()
            : null;
        $actor = $context === null ? request()->user() : $context->actor;
        if (! $actor instanceof Authenticatable) {
            return null;
        }

        $identifier = filter_var($actor->getAuthIdentifier(), FILTER_VALIDATE_INT);

        return $identifier === false ? null : $identifier;
    }

    private function tenantId(): ?string
    {
        $adapter = app()->bound(TenancyAdapter::class)
            ? app(TenancyAdapter::class)
            : new NullTenancyAdapter;

        return $adapter->tenantId();
    }
}
