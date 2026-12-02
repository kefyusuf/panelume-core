<?php

declare(strict_types=1);

namespace Panelume\Relations;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation as EloquentRelation;
use Panelume\Resources\ResourceRequestResolver;
use Panelume\Support\ResourceAuthorizer;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class RelationRequestContextResolver
{
    public function __construct(
        private ResourceRequestResolver $resourceRequestResolver,
        private ?RelationManagerResolver $relationManagerResolver = null,
        private ?ResourceAuthorizer $resourceAuthorizer = null,
    ) {
        $this->relationManagerResolver ??= new RelationManagerResolver;
        $this->resourceAuthorizer ??= new ResourceAuthorizer;
    }

    public function resolve(string $resource, int $id, string $relation, ?string $parentAbility = null): ResolvedRelationRequest
    {
        $resolvedResource = $this->resourceRequestResolver->resolveResource($resource);
        $parent = $this->resourceRequestResolver->resolveRecord($resolvedResource, $id);
        if ($parentAbility !== null) {
            $this->resourceAuthorizer->authorizeRequestRecord($parentAbility, $resolvedResource, $parent);
        }
        $relationManager = $this->relationManagerResolver->resolve($resolvedResource, $relation);
        $legacyRelation = $relationManager ? null : $resolvedResource->getRelation($relation);
        $relationshipName = $relationManager ? $relationManager->relationship : $relation;
        $relationship = $this->resolveRelationship(
            $parent,
            $relationshipName,
        );

        return new ResolvedRelationRequest(
            $resolvedResource,
            $parent,
            $relationship,
            $relationManager,
            $legacyRelation,
        );
    }

    private function resolveRelationship(Model $parent, string $relationship): EloquentRelation
    {
        if (!method_exists($parent, $relationship)) {
            throw new NotFoundHttpException("Relation [{$relationship}] not found.");
        }

        return $parent->{$relationship}();
    }
}
