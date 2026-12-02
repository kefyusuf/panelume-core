<?php

declare(strict_types=1);

namespace Panelume\Resources;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Panelume\Tenancy\NullTenancyAdapter;
use Panelume\Tenancy\TenantQueryScope;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Phase 13 — resolves and validates a nested parent context for child routes.
 */
final class NestedResourceContextResolver
{
    private TenantQueryScope $tenantScope;

    public function __construct(
        private ResourceRegistry $registry,
        ?TenantQueryScope $tenantScope = null,
    ) {
        $this->tenantScope = $tenantScope ?? new TenantQueryScope(new NullTenancyAdapter);
    }

    public function resolve(string $parentSlug, int|string $parentId, string $childSlug): NestedResourceContext
    {
        $child = $this->registry->findBySlug($childSlug);
        if ($child === null) {
            throw new NotFoundHttpException("Resource [{$childSlug}] not found.");
        }

        $nested = $child->getNested();
        if ($nested === null || $nested->parentRelationship() === '') {
            throw new NotFoundHttpException("Resource [{$childSlug}] is not nested.");
        }

        if ($nested->parentResource() !== $parentSlug) {
            throw new NotFoundHttpException(
                "Resource [{$childSlug}] is nested under [{$nested->parentResource()}], not [{$parentSlug}]."
            );
        }

        $parent = $this->registry->findBySlug($parentSlug);
        if ($parent === null) {
            throw new NotFoundHttpException("Parent resource [{$parentSlug}] not found.");
        }

        $parentRecord = $this->findParentRecord($parent, $parentId);
        if ($parentRecord === null) {
            throw new NotFoundHttpException("Parent record [{$parentId}] not found.");
        }

        return new NestedResourceContext(
            $child,
            $nested,
            $parent,
            $parentRecord,
            $this->belongsTo($child, $nested->parentRelationship()),
        );
    }

    public function childQuery(NestedResourceContext $context): Builder
    {
        $model = $context->child->model();
        $query = $this->tenantScope->apply($context->child, $model::query());
        $this->applyParentScope($context, $query);

        return $query;
    }

    /**
     * Apply the parent FK constraint to a child query builder.
     */
    public function applyParentScope(NestedResourceContext $context, Builder $query): void
    {
        $query->where($query->getModel()->qualifyColumn($context->foreignKey()), $context->parentKeyId());
    }

    private function belongsTo(Resource $resource, string $relationship): ?BelongsTo
    {
        $modelClass = $resource->model();
        $model = new $modelClass;
        if (! method_exists($model, $relationship)) {
            return null;
        }

        $relation = $model->{$relationship}();

        return $relation instanceof BelongsTo ? $relation : null;
    }

    /**
     * Force the parent FK onto create/update payloads so clients cannot re-parent.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function injectParentAttributes(NestedResourceContext $context, array $data): array
    {
        $data[$context->foreignKey()] = $context->parentKeyId();

        return $data;
    }

    /**
     * Assert an existing child row belongs to the parent (and thus is in scope).
     */
    public function assertChildBelongsToParent(NestedResourceContext $context, Model $childRecord): void
    {
        $actual = $childRecord->{$context->foreignKey()} ?? null;
        $expected = $context->parentKeyId();

        if ($actual === null || (string) $actual !== (string) $expected) {
            throw new NotFoundHttpException('Record not found under this parent.');
        }
    }

    private function findParentRecord(Resource $parent, int|string $parentId): ?Model
    {
        $query = $this->tenantScope->apply($parent, $parent->model()::query());

        return StrictRecordIdList::isValid($query->getModel(), $parentId) ? $query->find($parentId) : null;
    }
}
