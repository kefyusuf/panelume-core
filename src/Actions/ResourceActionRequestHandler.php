<?php

declare(strict_types=1);

namespace Panelume\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\JsonResponse;
use Panelume\Access\AccessProblem;
use Panelume\Support\RequestId;

class ResourceActionRequestHandler
{
    public function __construct(
        private ResourceActionExecutionHandler $resourceActionExecutionHandler,
        private ResourceBulkActionHandler $resourceBulkActionHandler,
    ) {}

    public function execute(
        ResolvedResourceActionRequest $context,
        array $payload,
        ?Authenticatable $user,
    ): JsonResponse {
        $result = $this->resourceActionExecutionHandler->execute(
            $context->resource,
            $context->actionName,
            $context->label,
            $context->action,
            $context->record,
            $payload,
            $user,
        );

        if (! $result->success) {
            return AccessProblem::validationFailed([])
                ->toResponse(app(RequestId::class)->for(request()));
        }

        return response()->json([
            'success' => true,
            'message' => $result->message,
            'jobId' => $result->jobId,
        ], 200);
    }

    public function bulk(
        string $resource,
        string $action,
        array $payload,
        ?Authenticatable $user,
    ): JsonResponse {
        $ids = $payload['ids'] ?? [];

        if (empty($ids) || !is_array($ids)) {
            return response()->json(['message' => 'No records selected.'], 422);
        }

        try {
            $result = $this->resourceBulkActionHandler->handle(
                $resource,
                $action,
                $ids,
                $payload,
                $user,
            );
        } catch (\Throwable $exception) {
            return AccessProblem::validationFailed([])
                ->toResponse(app(RequestId::class)->for(request()));
        }

        return response()->json([
            'success' => $result['success'],
            'results' => $result['results'],
        ], $result['success'] ? 200 : 422);
    }
}
