<?php

declare(strict_types=1);

namespace Panelume\Relations;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation as EloquentRelation;
use Panelume\Resources\Resource;
use Panelume\Support\Relation as LegacyRelation;

class ResolvedRelationRequest
{
    public function __construct(
        public readonly Resource $resource,
        public readonly Model $parent,
        public readonly EloquentRelation $relationship,
        public readonly ?RelationManager $relationManager = null,
        public readonly ?LegacyRelation $legacyRelation = null,
    ) {}
}
