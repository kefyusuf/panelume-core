<?php

declare(strict_types=1);

namespace Panelume\Relations;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Relation as EloquentRelation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Panelume\Support\Relation as LegacyRelation;

/**
 * @deprecated Compatibility path for the inline Support\Relation API. New
 * relation managers use RelationManagerDataHandler. See docs/adr/ADR-0005-canonical-seams.md.
 */
class LegacyRelationDataHandler
{
    public function __construct(private RelationInputRulesBuilder $relationInputRulesBuilder) {}

    public function index(EloquentRelation $relationship, int $perPage): JsonResponse
    {
        $related = $relationship->paginate($perPage);

        return response()->json([
            'data' => $related->items(),
            'total' => $related->total(),
            'currentPage' => $related->currentPage(),
            'perPage' => $related->perPage(),
        ]);
    }

    public function store(EloquentRelation $relationship, LegacyRelation $relation, array $input): JsonResponse
    {
        if ($relationship instanceof BelongsToMany) {
            if (!$relation->isAttachable()) {
                abort(403, 'Attaching related records not allowed.');
            }
        } elseif (!$relation->isCreatable()) {
            abort(403, 'Creating related records not allowed.');
        }

        $rules = $this->relationInputRulesBuilder->buildLegacyRules($relation);
        $validator = Validator::make($input, $rules);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors()->toArray(),
            ], 422);
        }

        if ($relationship instanceof BelongsToMany) {
            $validated = $validator->validated();
            $pivotData = $this->relationInputRulesBuilder->extractLegacyPivotData($relation, $validated);
            $relatedId = $validated['id'] ?? null;

            if (!$relatedId) {
                return response()->json(['message' => 'ID required for BelongsToMany attach.'], 422);
            }

            $relationship->attach((int) $relatedId, $pivotData);
            $record = $relationship->find((int) $relatedId);
        } else {
            $record = $relationship->create($validator->validated());
        }

        return response()->json(['data' => $record], 201);
    }

    public function update(EloquentRelation $relationship, LegacyRelation $relation, mixed $relatedId, array $input): JsonResponse
    {
        if (!$relation->isEditable()) {
            abort(403, 'Editing related records not allowed.');
        }

        if ($relationship instanceof BelongsToMany) {
            $pivotData = $this->relationInputRulesBuilder->extractLegacyPivotData($relation, $input);
            if (!empty($pivotData)) {
                $relationship->updateExistingPivot($relatedId, $pivotData);
            }
            $record = $relationship->find($relatedId);
        } else {
            $record = $relationship->findOrFail($relatedId);
            $rules = $this->relationInputRulesBuilder->buildLegacyRules($relation, $record);
            $validator = Validator::make($input, $rules);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed.',
                    'errors' => $validator->errors()->toArray(),
                ], 422);
            }

            $record->update($validator->validated());
        }

        return response()->json(['data' => $record]);
    }

    public function destroy(EloquentRelation $relationship, LegacyRelation $relation, mixed $relatedId): Response
    {
        if ($relationship instanceof BelongsToMany) {
            if (!$relation->isDetachable()) {
                abort(403, 'Detaching related records not allowed.');
            }

            $relationship->detach($relatedId);

            return response()->noContent();
        }

        if (!$relation->isDeletable()) {
            abort(403, 'Deleting related records not allowed.');
        }

        $record = $relationship->findOrFail($relatedId);
        $record->delete();

        return response()->noContent();
    }
}
