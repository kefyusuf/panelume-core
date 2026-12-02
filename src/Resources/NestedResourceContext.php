<?php

declare(strict_types=1);

namespace Panelume\Resources;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Phase 13 — resolved parent context for a nested child route.
 */
final class NestedResourceContext
{
    public function __construct(
        public readonly Resource $child,
        public readonly NestedResource $nested,
        public readonly Resource $parent,
        public readonly Model $parentRecord,
        private readonly ?BelongsTo $relationship = null,
    ) {}

    public function foreignKey(): string
    {
        return $this->relationship?->getForeignKeyName() ?? $this->nested->foreignKey();
    }

    public function parentKeyId(): int|string
    {
        return $this->parentRecord->getAttribute($this->relationship?->getOwnerKeyName() ?? $this->parentRecord->getKeyName());
    }
}
