<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Panelume\Access\AccessProblem;
use Panelume\Resources\InlineFieldUpdateException;
use Panelume\Resources\ResourceOperations;
use Panelume\Resources\ResourceRecordRequestContextResolver;
use Panelume\Resources\ResourceRegistry;
use Panelume\Resources\ResourceRequestResolver;
use Panelume\Support\RequestId;

class InlineUpdateController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private ResourceRegistry $registry,
        private ?ResourceRecordRequestContextResolver $resourceRecordRequestContextResolver = null,
        private ?ResourceOperations $resourceOperations = null,
    ) {
        $this->resourceRecordRequestContextResolver ??= new ResourceRecordRequestContextResolver(
            new ResourceRequestResolver($this->registry),
        );
        $this->resourceOperations ??= new ResourceOperations;
    }

    public function __invoke(string $resource, int|string $id): JsonResponse
    {
        $context = $this->resourceRecordRequestContextResolver->resolve($resource, $id);
        $record = $context->record;

        $this->authorize('update', $record);
        $input = request()->validate(['expected_version' => 'nullable|string|max:128']);

        try {
            $updatedRecord = $this->resourceOperations->updateField(
                $context->resource,
                $record,
                request('field'),
                request('value'),
                $input['expected_version'] ?? null,
            );
        } catch (InlineFieldUpdateException $exception) {
            if ($exception->conflict !== null) {
                return AccessProblem::stateConflict([
                    'current_version' => $exception->conflict->currentVersion,
                ])->toResponse(app(RequestId::class)->for(request()));
            }

            return response()->json([
                'message' => $exception->getMessage(),
                'errors' => $exception->errors,
            ], 422);
        }

        return response()->json([
            'data' => $updatedRecord,
        ]);
    }
}
