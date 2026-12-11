<?php

declare(strict_types=1);

namespace Panelume\Relations;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Panelume\Access\ExecutionContextHolder;
use Panelume\Resources\ResourceRegistry;
use Panelume\Support\ResourceAuthorizer;
use Panelume\Tenancy\TenantQueryScope;

final class RelationRecordAccess
{
    public function __construct(
        private ResourceRegistry $resources,
        private TenantQueryScope $tenantScope,
        private ResourceAuthorizer $authorizer,
        private ExecutionContextHolder $contexts,
    ) {}

    public function restrictIndex(ResolvedRelationRequest $context): void
    {
        $relationship = $context->relationship;
        $query = $relationship->getQuery();
        $scope = $this->resources->findByModel($relationship->getRelated()::class) ?? $context->resource;
        $this->tenantScope->apply($scope, $query);

        $model = $relationship->getRelated();
        $candidates = clone $query;
        $candidates->select($model->qualifyColumn('*'))->reorder();
        $allowedKeys = [];
        foreach ($candidates->lazyById(200, $model->getQualifiedKeyName(), $model->getKeyName()) as $record) {
            if ($this->allows('view', $record)) {
                $allowedKeys[] = $record->getKey();
            }
        }

        $query->whereKey($allowedKeys);
    }

    public function authorizeStore(ResolvedRelationRequest $context, array $input): void
    {
        $relationship = $context->relationship;
        $model = $relationship->getRelated();
        if ($relationship instanceof BelongsToMany && isset($input['id'])) {
            $key = $input['id'];
            abort_unless(is_int($key) || (is_string($key) && ctype_digit($key)), 422);
            $record = $this->scoped($context, $model->newQuery())->findOrFail($key);
            abort_unless($this->allows('view', $record), 403);

            return;
        }

        abort_unless($this->allows('create', $model), 403);
    }

    public function authorizeExisting(ResolvedRelationRequest $context, mixed $key, string $ability): void
    {
        abort_unless(is_int($key) || is_string($key), 404);
        $relationship = $context->relationship;
        $model = $relationship->getRelated();
        $query = $this->scoped($context, $relationship->getQuery());
        $record = (clone $query)->findOrFail($key, [$model->qualifyColumn('*')]);
        abort_unless($this->allows($ability, $record), 403);
    }

    private function scoped(ResolvedRelationRequest $context, Builder $query): Builder
    {
        $scope = $this->resources->findByModel($query->getModel()::class) ?? $context->resource;

        return $this->tenantScope->apply($scope, $query);
    }

    private function allows(string $ability, Model $record): bool
    {
        $context = $this->contexts->inspect();
        $actor = $context === null ? Auth::user() : $context->actor;
        $resource = $this->resources->findByModel($record::class);
        if ($resource === null) {
            return $actor instanceof Authenticatable && Gate::forUser($actor)->allows($ability, $ability === 'create' ? $record::class : $record);
        }

        return ($context === null || $context->panel->hasResource($resource))
            && $this->authorizer->allows($actor, $ability, $resource, $context?->panel->id, $ability === 'create' ? null : $record);
    }
}
