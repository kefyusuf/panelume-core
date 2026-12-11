<?php

declare(strict_types=1);

namespace Panelume\Resources;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Panelume\Events\ResourceCreated;
use Panelume\Events\ResourceDeleted;
use Panelume\Events\ResourceUpdated;
use Panelume\Forms\Form;
use Panelume\State\StateFieldRuleBuilder;
use Panelume\State\TransitionCompiler;
use Panelume\Tenancy\NullTenancyAdapter;
use Panelume\Tenancy\TenantQueryScope;

/**
 * Deep module for resource mutations under an Execution Context.
 *
 * Callers and tests cross this seam for create, update, delete, inline field
 * update, and bulk delete. Validation, hooks, events, transactions, and
 * bulk tenancy live here — not in peer controllers.
 */
class ResourceOperations
{
    private ResourceInputRulesBuilder $inputRules;

    private ResourceInlineFieldRuleBuilder $inlineRules;

    private TenantQueryScope $tenantScope;

    private ?ResourceRichTextSanitizer $richTextSanitizer = null;

    public function __construct(
        ?ResourceInputRulesBuilder $inputRules = null,
        ?ResourceInlineFieldRuleBuilder $inlineRules = null,
        ?TenantQueryScope $tenantScope = null,
    ) {
        $this->inputRules = $inputRules ?? new ResourceInputRulesBuilder;
        $this->inlineRules = $inlineRules ?? new ResourceInlineFieldRuleBuilder;
        $this->tenantScope = $tenantScope ?? new TenantQueryScope(new NullTenancyAdapter);
    }

    public function create(Resource $resource, array $data, ?NestedResourceContext $parentContext = null): Model
    {
        $submitted = $this->validate($resource, $data);
        $validated = $parentContext === null
            ? $submitted
            : $this->nestedResolver()->injectParentAttributes($parentContext, $submitted);

        try {
            return DB::transaction(function () use ($resource, $validated): Model {
                $form = $resource->getForm();
                $data = $resource->beforeSave($validated, $form, null);
                $data = $resource->beforeCreate($data, $form);
                $data = $this->sanitizeRichText($form, $data);
                $record = ($resource->model())::create($data);

                $resource->afterCreate($record);
                $resource->afterSave($record);

                event(new ResourceCreated($resource, $record, $data));

                return $record;
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw $this->uniqueViolation($exception, new ($resource->model()), $submitted);
        }
    }

    public function update(
        Resource $resource,
        Model $record,
        array $data,
        ?NestedResourceContext $parentContext = null,
    ): Model {
        if ($parentContext !== null) {
            $this->nestedResolver()->assertChildBelongsToParent($parentContext, $record);
        }

        $submitted = $this->validate($resource, $data, $record);
        $validated = $parentContext === null
            ? $submitted
            : $this->nestedResolver()->injectParentAttributes($parentContext, $submitted);

        try {
            return $record->getConnection()->transaction(fn () => $this->updateRecord($resource, $record, $validated));
        } catch (UniqueConstraintViolationException $exception) {
            throw $this->uniqueViolation($exception, $record, $submitted);
        }
    }

    public function delete(Resource $resource, Model $record): void
    {
        $record->getConnection()->transaction(fn () => $this->deleteRecord($resource, $record));
    }

    private function deleteRecord(Resource $resource, Model $record): bool
    {
        $resource->beforeDelete($record);
        if (! $record->delete()) {
            return false;
        }
        $resource->afterDelete($record);
        event(new ResourceDeleted($resource, $record));

        return true;
    }

    public function updateField(
        Resource $resource,
        Model $record,
        mixed $field,
        mixed $value,
        ?string $expectedVersion = null,
    ): Model {
        $fieldName = $this->resolveFieldName($field);
        $conflicts = new ResourceConflictCheckHandler;
        $expectedVersion ??= $conflicts->check($resource, $record, null)->currentVersion;

        return $record->getConnection()->transaction(function () use ($resource, $record, $fieldName, $value, $expectedVersion, $conflicts): Model {
            $lookup = $this->tenantScope->apply($resource, $record->newQuery());
            $lookup->whereKey($record->getKey())->lockForUpdate();
            $locked = $lookup->firstOrFail();
            $conflict = $conflicts->check($resource, $locked, $expectedVersion);
            if ($conflict->conflict) {
                throw new InlineFieldUpdateException($conflict->message ?? 'This record was modified.', [], $conflict);
            }

            if (isset(StateFieldRuleBuilder::rulesFor($resource, $locked)[$fieldName])) {
                throw new InlineFieldUpdateException('Validation failed.', [$fieldName => ['This field is locked in the current state.']]);
            }
            if (isset(TransitionCompiler::compile($resource)[$fieldName]) && $value !== $locked->getAttribute($fieldName)) {
                throw new InlineFieldUpdateException('Validation failed.', [$fieldName => ['Use the declared action to change this state.']]);
            }

            $rules = $this->inlineRules->build($resource, $fieldName);
            $validator = Validator::make([$fieldName => $value], [$fieldName => $rules]);
            if ($validator->fails()) {
                throw new InlineFieldUpdateException('Validation failed.', $validator->errors()->toArray());
            }

            return $this->updateRecord($resource, $locked, [$fieldName => $value])->refresh();
        });
    }

    public function bulkDelete(Resource $resource, mixed $ids): ResolvedResourceBulkDelete
    {
        $query = $resource->model()::query();
        $model = $query->getModel();
        $ids = StrictRecordIdList::normalize($ids, $model);
        if ($ids === null) {
            throw new ResourceBulkDeleteException('No record IDs provided.');
        }

        $deleted = $model->getConnection()->transaction(function () use ($resource, $query, $ids, $model): int {
            $lookup = $this->tenantScope->apply($resource, $query);
            $lookup->whereKey($ids)->orderBy($model->getQualifiedKeyName())->lockForUpdate();
            $records = $lookup->get();
            $count = 0;
            foreach ($records as $record) {
                $count += (int) $this->deleteRecord($resource, $record);
            }

            return $count;
        });

        return new ResolvedResourceBulkDelete(success: true, deleted: $deleted);
    }

    private function updateRecord(Resource $resource, Model $record, array $data): Model
    {
        $form = $resource->getForm();
        $original = $record->toArray();
        $data = $resource->beforeSave($data, $form, $record);
        $data = $resource->beforeUpdate($record, $data, $form);
        $record->update($this->sanitizeRichText($form, $data));
        $resource->afterUpdate($record);
        $resource->afterSave($record);
        event(new ResourceUpdated($resource, $record, $original, $record->getChanges()));

        return $record;
    }

    private function validate(Resource $resource, array $data, ?Model $record = null): array
    {
        $rules = $this->inputRules->build($resource, $record);
        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }

    private function sanitizeRichText(?Form $form, array $data): array
    {
        if ($form === null) {
            return $data;
        }

        $this->richTextSanitizer ??= new ResourceRichTextSanitizer;

        return $this->richTextSanitizer->sanitize($data, $form->toSchema()['fields']);
    }

    private function resolveFieldName(mixed $field): string
    {
        if (! $field || ! is_string($field)) {
            throw new InlineFieldUpdateException(
                'The "field" parameter is required.',
                ['field' => ['Field name is required.']],
            );
        }

        return $field;
    }

    private function uniqueViolation(
        UniqueConstraintViolationException $exception,
        Model $model,
        array $submitted,
    ): ValidationException {
        $field = (new ResourceUniqueFieldResolver)->resolve($exception, $model);
        $key = $field !== null && array_key_exists($field, $submitted) ? $field : 'unique';

        return ValidationException::withMessages([
            $key => 'This value is already in use by another record.',
        ]);
    }

    private function nestedResolver(): NestedResourceContextResolver
    {
        return new NestedResourceContextResolver(app(ResourceRegistry::class));
    }
}
