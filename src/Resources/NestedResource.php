<?php

declare(strict_types=1);

namespace Panelume\Resources;

/**
 * Phase 13 — declares that a resource is nested under another resource.
 *
 * Example:
 *   NestedResource::under('orgs')->via('organization')
 *
 * `under()` is the parent resource slug; `via()` is the child's BelongsTo
 * relation name used for scoping and FK injection.
 */
final class NestedResource
{
    private function __construct(
        private string $parentResource,
        private string $parentRelationship,
        private string $parentTitleAttribute = 'name',
        private bool $showInTopNavigation = false,
    ) {}

    public static function under(string $parentResourceSlug): self
    {
        return new self($parentResourceSlug, '');
    }

    public function via(string $childBelongsToRelation): self
    {
        return new self(
            $this->parentResource,
            $childBelongsToRelation,
            $this->parentTitleAttribute,
            $this->showInTopNavigation,
        );
    }

    public function titleAttribute(string $attribute): self
    {
        return new self(
            $this->parentResource,
            $this->parentRelationship,
            $attribute,
            $this->showInTopNavigation,
        );
    }

    /** Opt the nested resource into top-level navigation (default: hidden). */
    public function showInNavigation(bool $show = true): self
    {
        return new self(
            $this->parentResource,
            $this->parentRelationship,
            $this->parentTitleAttribute,
            $show,
        );
    }

    public function parentResource(): string
    {
        return $this->parentResource;
    }

    public function parentRelationship(): string
    {
        return $this->parentRelationship;
    }

    public function parentTitleAttribute(): string
    {
        return $this->parentTitleAttribute;
    }

    public function showInTopNavigation(): bool
    {
        return $this->showInTopNavigation;
    }

    /** Foreign key column on the child model (assumes `{relation}_id`). */
    public function foreignKey(): string
    {
        return $this->parentRelationship.'_id';
    }

    /** @return array<string, mixed> */
    public function toSchema(): array
    {
        return [
            'parentResource' => $this->parentResource,
            'parentRelationship' => $this->parentRelationship,
            'parentTitleAttribute' => $this->parentTitleAttribute,
            'foreignKey' => $this->foreignKey(),
        ];
    }
}
