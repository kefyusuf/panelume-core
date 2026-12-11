<?php

declare(strict_types=1);

namespace Panelume\Contracts;

/**
 * Optional typed contribution: mutates compiled resource schema.
 * Implement together with Plugin or via LegacyPluginAdapter (A3).
 */
interface ProvidesSchema
{
    public function modifySchema(array $schema, string $resourceSlug): array;

    /** Whether this contribution should run for the given panel (null = all). */
    public function schemaPanels(): ?array;
}
