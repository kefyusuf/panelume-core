<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;
use Panelume\Access\AccessProblem;
use Panelume\Access\ExecutionContextHolder;
use Panelume\Resources\NestedResourceContext;
use Panelume\Resources\NestedResourceContextResolver;
use Panelume\Resources\Resource;
use Panelume\Resources\ResourceOperations;
use Panelume\Resources\ResourceRecordRequestContextResolver;
use Panelume\Resources\ResourceRegistry;
use Panelume\Resources\ResourceRequestResolver;
use Panelume\Resources\ResourceTableDataHandler;
use Panelume\Resources\StrictRecordIdList;
use Panelume\Support\RequestId;
use Panelume\Support\ResourceAuthorizer;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ResourceDataController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private ResourceRegistry $registry,
        private ?ResourceRequestResolver $resourceRequestResolver = null,
        private ?ResourceRecordRequestContextResolver $resourceRecordRequestContextResolver = null,
        private ?ResourceTableDataHandler $resourceTableDataHandler = null,
        private ?ResourceOperations $resourceOperations = null,
        private ?ExecutionContextHolder $executionContextHolder = null,
        private ?NestedResourceContextResolver $nestedResolver = null,
        private ?ResourceAuthorizer $resourceAuthorizer = null,
    ) {
        $this->resourceRequestResolver ??= new ResourceRequestResolver($this->registry);
        $this->resourceRecordRequestContextResolver ??= new ResourceRecordRequestContextResolver(
            $this->resourceRequestResolver,
        );
        $this->resourceTableDataHandler ??= new ResourceTableDataHandler;
        $this->resourceOperations ??= new ResourceOperations;
        $this->executionContextHolder ??= app()->bound(ExecutionContextHolder::class)
            ? app(ExecutionContextHolder::class)
            : null;
        $this->nestedResolver ??= new NestedResourceContextResolver($this->registry);
        $this->resourceAuthorizer ??= new ResourceAuthorizer;
    }

    // ---- Nested resource (Phase 13) ----

    public function nestedIndex(string $parent, int|string $parentId, string $resource): JsonResponse
    {
        $nested = $this->nestedResolver->resolve($parent, $parentId, $resource);
        $this->resourceAuthorizer->authorizeRequestRecord('view', $nested->parent, $nested->parentRecord);
        $found = $nested->child;

        if (! $this->hasExactCentralAuthorization($found, 'index')) {
            $this->authorize('viewAny', $found->model());
        }

        return $this->resourceTableDataHandler->index($found, request()->all(), $nested);
    }

    public function nestedShow(string $parent, int|string $parentId, string $resource, int|string $id): JsonResponse
    {
        $nested = $this->nestedResolver->resolve($parent, $parentId, $resource);
        $this->resourceAuthorizer->authorizeRequestRecord('view', $nested->parent, $nested->parentRecord);
        $record = $this->resolveNestedRecord($nested, $id);

        if (! $this->hasExactCentralAuthorization($nested->child, 'show')) {
            $this->authorize('view', $record);
        }

        return response()->json(['data' => $record]);
    }

    public function nestedStore(string $parent, int|string $parentId, string $resource): JsonResponse
    {
        $nested = $this->nestedResolver->resolve($parent, $parentId, $resource);
        $this->resourceAuthorizer->authorizeRequestRecord('update', $nested->parent, $nested->parentRecord);
        $found = $nested->child;
        $this->authorize('create', $found->model());

        return $this->writeResource(
            fn () => $this->resourceOperations->create($found, request()->all(), $nested),
            201,
        );
    }

    public function nestedUpdate(string $parent, int|string $parentId, string $resource, int|string $id): JsonResponse
    {
        $nested = $this->nestedResolver->resolve($parent, $parentId, $resource);
        $this->resourceAuthorizer->authorizeRequestRecord('update', $nested->parent, $nested->parentRecord);
        $record = $this->resolveNestedRecord($nested, $id);
        $this->authorize('update', $record);

        return $this->writeResource(
            fn () => $this->resourceOperations->update($nested->child, $record, request()->all(), $nested),
        );
    }

    public function nestedDestroy(string $parent, int|string $parentId, string $resource, int|string $id): JsonResponse
    {
        $nested = $this->nestedResolver->resolve($parent, $parentId, $resource);
        $this->resourceAuthorizer->authorizeRequestRecord('update', $nested->parent, $nested->parentRecord);
        $record = $this->resolveNestedRecord($nested, $id);
        $this->authorize('delete', $record);

        $this->resourceOperations->delete($nested->child, $record);

        return response()->json(['message' => 'Deleted.'], 200);
    }

    private function resolveNestedRecord(NestedResourceContext $nested, int|string $id): Model
    {
        $query = $this->nestedResolver->childQuery($nested);
        $record = StrictRecordIdList::isValid($query->getModel(), $id) ? $query->find($id) : null;

        if ($record === null) {
            throw new NotFoundHttpException("Record [{$id}] not found.");
        }

        return $record;
    }

    public function index(string $resource): JsonResponse
    {
        $found = $this->resolve($resource);
        if (! $this->hasExactCentralAuthorization($found, 'index')) {
            $this->authorize('viewAny', $found->model());
        }

        return $this->resourceTableDataHandler->index($found, request()->all());
    }

    public function show(string $resource, int|string $id): JsonResponse
    {
        $context = $this->resourceRecordRequestContextResolver->resolve($resource, $id);
        $record = $context->record;

        if (! $this->hasExactCentralAuthorization($context->resource, 'show')) {
            $this->authorize('view', $record);
        }

        return response()->json(['data' => $record]);
    }

    public function store(string $resource): JsonResponse
    {
        $found = $this->resolve($resource);
        $modelClass = $found->model();
        $this->authorize('create', $modelClass);

        return $this->writeResource(
            fn () => $this->resourceOperations->create($found, request()->all()),
            201,
        );
    }

    public function update(string $resource, int|string $id): JsonResponse
    {
        $context = $this->resourceRecordRequestContextResolver->resolve($resource, $id);
        $record = $context->record;

        $this->authorize('update', $record);

        return $this->writeResource(
            fn () => $this->resourceOperations->update(
                $context->resource,
                $record,
                request()->all(),
            ),
        );
    }

    public function destroy(string $resource, int|string $id): JsonResponse
    {
        $context = $this->resourceRecordRequestContextResolver->resolve($resource, $id);
        $record = $context->record;

        $this->authorize('delete', $record);

        $this->resourceOperations->delete($context->resource, $record);

        return response()->json(['message' => 'Deleted.'], 200);
    }

    private function resolve(string $resource): Resource
    {
        return $this->resourceRequestResolver->resolveResource($resource);
    }

    private function hasExactCentralAuthorization(Resource $resource, string $verb): bool
    {
        $context = $this->executionContextHolder?->inspect();
        if ($context === null && app()->bound(ExecutionContextHolder::class)) {
            $context = app(ExecutionContextHolder::class)->inspect();
        }

        return $context !== null
            && $context->operation->canonicalKey() === "resource.{$resource->slug()}.{$verb}";
    }

    private function writeResource(callable $callback, int $status = 200): JsonResponse
    {
        try {
            $record = $callback();
        } catch (ValidationException $exception) {
            return AccessProblem::validationFailed($exception->errors())
                ->toResponse(app(RequestId::class)->for(request()));
        }

        return response()->json(['data' => $record], $status);
    }
}
