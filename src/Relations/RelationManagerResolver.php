<?php

declare(strict_types=1);

namespace Panelume\Relations;

use Panelume\Contracts\HasRelationManagers;
use Panelume\Resources\Resource;

class RelationManagerResolver
{
    public function resolve(Resource $resource, string $relation): ?RelationManager
    {
        if (!$resource instanceof HasRelationManagers) {
            return null;
        }

        foreach ($resource->relations() as $relationManager) {
            if ($relationManager instanceof RelationManager && $relationManager->slug === $relation) {
                return $relationManager;
            }
        }

        return null;
    }
}
