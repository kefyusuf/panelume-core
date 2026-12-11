<?php

declare(strict_types=1);

namespace Panelume\Media;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Panelume\Access\ExecutionContextHolder;
use Panelume\Media\Contracts\RecordMediaDriver;
use Panelume\Resources\Resource as ResourceDefinition;
use Panelume\Resources\ResourceRegistry;
use Panelume\Support\ResourceAuthorizer;
use Panelume\Tenancy\TenantIsolationException;
use Panelume\Tenancy\TenantQueryScope;

class MediaRequestHandler
{
    public function __construct(private MediaLibraryManager $mediaLibraryManager) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'resource' => 'nullable|string',
            'model_id' => 'nullable|integer|min:0',
            'collection' => 'nullable|string',
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);

        $resource = $validated['resource'] ?? null;
        $modelId = (int) ($validated['model_id'] ?? 0);
        $collection = $validated['collection'] ?? null;
        $perPage = (int) ($validated['per_page'] ?? 50);
        $page = (int) ($validated['page'] ?? 1);

        $items = [];
        if ($resource !== null && $modelId > 0) {
            $owner = $this->authorizedOwner($resource, $modelId, 'view');
            if ($owner === null) {
                return $this->notFound();
            }

            $driver = $this->mediaLibraryManager->driver();
            if ($driver instanceof RecordMediaDriver) {
                [$resource, $record] = $owner;
                $items = $driver->getForRecord($resource, $record, $collection);
            }
        }

        return response()->json([
            'data' => array_slice($items, ($page - 1) * $perPage, $perPage),
            'total' => count($items),
            'currentPage' => $page,
            'perPage' => $perPage,
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $driver = $this->mediaLibraryManager->driver();
        if (! $driver instanceof RecordMediaDriver
            || ! $driver->deleteIfAuthorized($id, fn (string $slug, int|string $key): bool => $this->authorizedOwner($slug, $key, 'delete') !== null)) {
            return $this->notFound();
        }

        return response()->json(['message' => 'Media deleted.']);
    }

    public function reorder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'required|integer|min:1|distinct',
        ]);

        $driver = $this->mediaLibraryManager->driver();
        $ids = array_values(array_map('intval', $validated['ids']));

        if (! $driver instanceof RecordMediaDriver
            || ! $driver->reorderIfAuthorized($ids, fn (string $slug, int|string $key): bool => $this->authorizedOwner($slug, $key, 'update') !== null)) {
            return $this->notFound();
        }

        return response()->json(['message' => 'Reordered successfully.']);
    }

    public function allowsUpload(string $slug, int $key): bool
    {
        return $this->authorizedOwner($slug, $key, 'update') !== null;
    }

    /** @return array{ResourceDefinition, Model}|null */
    private function authorizedOwner(string $slug, int|string $key, string $ability): ?array
    {
        $context = app(ExecutionContextHolder::class)->inspect();
        if ($context?->actor === null) {
            return null;
        }

        $resource = app(ResourceRegistry::class)->findBySlug($slug);
        if ($resource === null || ! $context->panel->hasResource($resource)) {
            return null;
        }

        $modelClass = $resource->model();
        if (! is_a($modelClass, Model::class, true)) {
            return null;
        }

        try {
            $record = app(TenantQueryScope::class)->apply($resource, $modelClass::query())->find($key);
        } catch (TenantIsolationException) {
            return null;
        }
        if ($record === null
            || (string) $record->getKey() !== (string) $key
            || ! app(ResourceAuthorizer::class)->allows($context->actor, $ability, $resource, $context->panel->id, $record)) {
            return null;
        }

        return [$resource, $record];
    }

    private function notFound(): JsonResponse
    {
        return response()->json(['message' => 'Media not found.'], 404);
    }
}
