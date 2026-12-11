<?php

declare(strict_types=1);

namespace Panelume\Relations;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Relation as EloquentRelation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Panelume\Access\AccessProblem;
use Panelume\Support\RequestId;
use Panelume\Tables\Query\TableDataResponseFactory;
use Panelume\Tables\Query\TableQueryBuilder;

class RelationManagerDataHandler
{
    public function __construct(
        private RelationInputRulesBuilder $relationInputRulesBuilder,
        private TableDataResponseFactory $tableDataResponseFactory,
    ) {}

    public function index(EloquentRelation $relationship, RelationManager $relationManager, array $query): JsonResponse
    {
        $builder = new TableQueryBuilder($relationManager->table());

        try {
            $result = $builder->apply($relationship->getQuery(), $query);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return $this->tableDataResponseFactory->make($result);
    }

    public function store(EloquentRelation $relationship, RelationManager $relationManager, array $input): JsonResponse
    {
        // Attach-an-existing-record flow for BelongsToMany: the payload
        // references the related row by id, so form-field validation does
        // not apply — only the pivot link is created.
        if ($relationship instanceof BelongsToMany && isset($input['id']) && is_numeric($input['id'])) {
            $relationship->syncWithoutDetaching([(int) $input['id']]);

            return response()->json(['data' => $relationship->find($input['id'])], 201);
        }

        $validator = Validator::make($input, $this->relationInputRulesBuilder->buildFormRules($relationManager->form()));

        if ($validator->fails()) {
            return AccessProblem::validationFailed($validator->errors()->toArray())->toResponse(
                app(RequestId::class)->for(request()),
            );
        }

        $validated = $validator->validated();
        $record = $relationship instanceof BelongsToMany
            ? $this->storeBelongsToManyRecord($relationship, $validated)
            : $relationship->create($validated);

        return response()->json(['data' => $record], 201);
    }

    public function update(EloquentRelation $relationship, RelationManager $relationManager, mixed $relatedId, array $input): JsonResponse
    {
        $record = $this->findRelatedRecord($relationship, $relatedId);
        $validator = Validator::make($input, $this->relationInputRulesBuilder->buildFormRules($relationManager->form(), $record));

        if ($validator->fails()) {
            return AccessProblem::validationFailed($validator->errors()->toArray())->toResponse(
                app(RequestId::class)->for(request()),
            );
        }

        $record->update($validator->validated());

        return response()->json(['data' => $record->fresh()]);
    }

    public function destroy(EloquentRelation $relationship, mixed $relatedId): Response
    {
        if ($relationship instanceof BelongsToMany) {
            $relationship->detach($relatedId);

            return response()->noContent();
        }

        $this->findRelatedRecord($relationship, $relatedId)->delete();

        return response()->noContent();
    }

    private function storeBelongsToManyRecord(BelongsToMany $relationship, array $validated): Model
    {
        $relatedId = $validated['id'] ?? null;

        if ($relatedId !== null) {
            $pivotData = $validated;
            unset($pivotData['id']);

            $relationship->attach((int) $relatedId, $pivotData);

            return $relationship->findOrFail((int) $relatedId);
        }

        return $relationship->create($validated);
    }

    private function findRelatedRecord(EloquentRelation $relationship, mixed $relatedId): Model
    {
        return $relationship->findOrFail($relatedId);
    }
}
