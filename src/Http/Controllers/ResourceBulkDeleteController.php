<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Panelume\Resources\Resource;
use Panelume\Resources\ResourceBulkDeleteException;
use Panelume\Resources\ResourceOperations;
use Panelume\Resources\ResourceRegistry;
use Panelume\Resources\ResourceRequestResolver;
use Panelume\Resources\StrictRecordIdList;
use Panelume\Tenancy\TenantQueryScope;

class ResourceBulkDeleteController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private ResourceRegistry $registry,
        private ?ResourceRequestResolver $resourceRequestResolver = null,
        private ?ResourceOperations $resourceOperations = null,
    ) {
        $this->resourceRequestResolver ??= new ResourceRequestResolver($this->registry);
        $this->resourceOperations ??= new ResourceOperations;
    }

    public function destroy(string $resource): JsonResponse
    {
        $found = $this->resourceRequestResolver->resolveResource($resource);
        $model = $found->model();
        $ids = StrictRecordIdList::normalize(request('ids', []), new $model);

        abort_if($ids === null, 403, 'Invalid record IDs.');

        $this->authorizeRecords($found, $ids);

        try {
            $result = $this->resourceOperations->bulkDelete($found, $ids);
        } catch (ResourceBulkDeleteException $exception) {
            return response()->json(['message' => 'No record IDs provided.'], 422);
        }

        return response()->json($result->toArray());
    }

    /** @param list<string> $ids */
    private function authorizeRecords(Resource $resource, array $ids): void
    {
        $query = app(TenantQueryScope::class)->apply($resource, $resource->model()::query());
        $records = $query->whereKey($ids)->get();
        abort_unless($records->count() === count($ids), 403, 'Unknown record IDs.');

        foreach ($records as $record) {
            $this->authorize('delete', $record);
        }
    }
}
