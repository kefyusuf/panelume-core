<?php

declare(strict_types=1);

namespace Panelume\Resources;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Panelume\Events\ResourceCreated;
use Panelume\Events\ResourceDeleted;
use Panelume\Events\ResourceUpdated;

/**
 * @deprecated Dead seam — no validation, no tenancy scope, no nested-resource
 * context. Use ResourceOperations instead. See docs/adr/ADR-0005-canonical-seams.md.
 */
class ResourceMutationHandler
{
    public function create(Resource $resource, array $validated): Model
    {
        return DB::transaction(function () use ($resource, $validated): Model {
            $form = $resource->getForm();
            $data = $resource->beforeSave($validated, $form, null);
            $data = $resource->beforeCreate($data, $form);
            $modelClass = $resource->model();
            $record = $modelClass::create($data);

            $resource->afterCreate($record);
            $resource->afterSave($record);

            event(new ResourceCreated($resource, $record, $data));

            return $record;
        });
    }

    public function update(Resource $resource, Model $record, array $validated): Model
    {
        return DB::transaction(function () use ($resource, $record, $validated): Model {
            $form = $resource->getForm();
            $original = $record->toArray();
            $data = $resource->beforeSave($validated, $form, $record);
            $data = $resource->beforeUpdate($record, $data, $form);

            $record->update($data);

            $resource->afterUpdate($record);
            $resource->afterSave($record);

            event(new ResourceUpdated($resource, $record, $original, $record->getChanges()));

            return $record;
        });
    }

    public function delete(Resource $resource, Model $record): void
    {
        DB::transaction(function () use ($resource, $record): void {
            $resource->beforeDelete($record);
            $record->delete();
            $resource->afterDelete($record);

            event(new ResourceDeleted($resource, $record));
        });
    }
}
