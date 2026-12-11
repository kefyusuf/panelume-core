<?php

declare(strict_types=1);

namespace Panelume\Relations;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Panelume\Access\AccessProblem;
use Panelume\State\RelationStateGuardEvaluator;
use Panelume\Support\RequestId;

class RelationDataRequestHandler
{
    public function __construct(
        private RelationManagerDataHandler $relationManagerDataHandler,
        private LegacyRelationDataHandler $legacyRelationDataHandler,
    ) {}

    public function index(ResolvedRelationRequest $context, array $query, int $perPage = 15): JsonResponse
    {
        if ($context->relationManager) {
            return $this->relationManagerDataHandler->index(
                $context->relationship,
                $context->relationManager,
                $query,
            );
        }

        return $this->legacyRelationDataHandler->index(
            $context->relationship,
            $perPage,
        );
    }

    public function store(ResolvedRelationRequest $context, array $input): JsonResponse
    {
        $guardResponse = $this->guardViolationResponse($context, 'store');
        if ($guardResponse !== null) {
            return $guardResponse;
        }

        if ($context->relationManager) {
            return $this->relationManagerDataHandler->store(
                $context->relationship,
                $context->relationManager,
                $input,
            );
        }

        if (!$context->legacyRelation) {
            abort(404);
        }

        return $this->legacyRelationDataHandler->store(
            $context->relationship,
            $context->legacyRelation,
            $input,
        );
    }

    public function update(ResolvedRelationRequest $context, mixed $relatedId, array $input): JsonResponse
    {
        $guardResponse = $this->guardViolationResponse($context, 'update');
        if ($guardResponse !== null) {
            return $guardResponse;
        }

        if ($context->relationManager) {
            return $this->relationManagerDataHandler->update(
                $context->relationship,
                $context->relationManager,
                $relatedId,
                $input,
            );
        }

        if (!$context->legacyRelation) {
            abort(403, 'Editing related records not allowed.');
        }

        return $this->legacyRelationDataHandler->update(
            $context->relationship,
            $context->legacyRelation,
            $relatedId,
            $input,
        );
    }

    public function destroy(ResolvedRelationRequest $context, mixed $relatedId): Response
    {
        if ($context->relationManager) {
            return $this->relationManagerDataHandler->destroy(
                $context->relationship,
                $relatedId,
            );
        }

        if (!$context->legacyRelation) {
            abort(404);
        }

        return $this->legacyRelationDataHandler->destroy(
            $context->relationship,
            $context->legacyRelation,
            $relatedId,
        );
    }

    private function guardViolationResponse(ResolvedRelationRequest $context, string $verb): ?JsonResponse
    {
        $relationKey = null;
        if ($context->relationManager !== null) {
            $relationKey = $context->relationManager->slug;
        } elseif ($context->legacyRelation !== null) {
            $relationKey = $context->legacyRelation->name();
        }

        if ($relationKey === null) {
            return null;
        }

        $declaration = $context->resource->relationStateGuards()[$relationKey] ?? null;
        $evaluation = RelationStateGuardEvaluator::evaluate(
            is_array($declaration) ? $declaration : null,
            $context->parent->getAttributes(),
            $verb,
        );

        if (! $evaluation->blocked()) {
            return null;
        }

        return AccessProblem::stateConflict($evaluation->current())->toResponse(
            app(RequestId::class)->for(request()),
        );
    }
}
