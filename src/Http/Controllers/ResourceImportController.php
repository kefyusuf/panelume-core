<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Panelume\Access\AccessProblem;
use Panelume\Access\ExecutionContext;
use Panelume\Access\ExecutionContextHolder;
use Panelume\Imports\ImportRequestHandler;
use Panelume\Resources\Resource;
use Panelume\Resources\ResourceRegistry;
use Panelume\Support\RequestId;
use Panelume\Tenancy\NullTenancyAdapter;
use Panelume\Tenancy\TenancyAdapter;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ResourceImportController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private ResourceRegistry $registry,
        private ?ImportRequestHandler $importRequestHandler = null,
    ) {
        $this->importRequestHandler ??= app(ImportRequestHandler::class);
    }

    public function preview(string $resource): JsonResponse
    {
        $found = $this->resolve($resource);
        $this->authorizeCreate($found);

        try {
            $payload = $this->importRequestHandler->preview(
                $found,
                request()->file('file'),
                request()->input('mapping'),
                request()->input('options'),
            );
        } catch (ValidationException $exception) {
            return AccessProblem::validationFailed($exception->errors())
                ->toResponse(app(RequestId::class)->for(request()));
        }

        return response()->json($payload);
    }

    public function start(string $resource): JsonResponse
    {
        $found = $this->resolve($resource);
        $this->authorizeCreate($found);

        try {
            $payload = $this->importRequestHandler->start(
                $found,
                request()->file('file'),
                request()->input('mapping'),
                request()->input('options'),
                $this->actorId(),
                $this->tenancy()->tenantId(),
                $this->executionContext()?->panel->id,
            );
        } catch (ValidationException $exception) {
            return AccessProblem::validationFailed($exception->errors())
                ->toResponse(app(RequestId::class)->for(request()));
        }

        return response()->json($payload);
    }

    public function failedRows(string $resource, string $job): StreamedResponse
    {
        $found = $this->resolve($resource);
        $this->authorizeCreate($found);

        $tenancy = $this->tenancy();
        $tenantId = $tenancy->tenantId();
        if ($tenantId === null && ! ($tenancy instanceof NullTenancyAdapter)) {
            throw new NotFoundHttpException('No failed rows recorded for this import.');
        }

        $this->importRequestHandler->assertFailedRowsAccess(
            $found,
            $job,
            $this->actorId(),
            $tenantId,
            $this->executionContext()?->panel->id,
        );

        $disk = (string) config('fastpanel.import.disk', 'local');
        $path = "fastpanel-imports/failed-{$job}.csv";
        $filesystem = Storage::disk($disk);

        if (! $filesystem->exists($path)) {
            throw new NotFoundHttpException('No failed rows recorded for this import.');
        }

        return response()->streamDownload(
            static function () use ($filesystem, $path): void {
                $stream = $filesystem->readStream($path);
                if (! is_resource($stream)) {
                    throw new \RuntimeException('Could not read the failed-row report.');
                }

                try {
                    fpassthru($stream);
                } finally {
                    fclose($stream);
                }
            },
            "failed-rows-{$job}.csv",
            ['Content-Type' => 'text/csv'],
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

    /**
     * In the panel flow the route operation authorizer already enforced the
     * create ability and published an execution context; in unmanaged setups
     * fall back to the Laravel Gate like the other data controllers.
     */
    private function authorizeCreate(Resource $resource): void
    {
        if ($this->executionContext() !== null) {
            return;
        }

        $this->authorize('create', $resource->model());
    }

    private function actorId(): ?int
    {
        $context = $this->executionContext();
        $actor = $context === null ? request()->user() : $context->actor;
        if (! ($actor instanceof Authenticatable)) {
            return null;
        }

        $id = filter_var($actor->getAuthIdentifier(), FILTER_VALIDATE_INT);

        return $id === false ? null : $id;
    }

    private function executionContext(): ?ExecutionContext
    {
        return app()->bound(ExecutionContextHolder::class)
            ? app(ExecutionContextHolder::class)->inspect()
            : null;
    }

    private function tenancy(): TenancyAdapter
    {
        return app()->bound(TenancyAdapter::class)
            ? app(TenancyAdapter::class)
            : new NullTenancyAdapter;
    }
}
