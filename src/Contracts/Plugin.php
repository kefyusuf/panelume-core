<?php

declare(strict_types=1);

namespace Panelume\Contracts;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Eloquent\Builder;

interface Plugin
{
    public function name(): string;

    public function version(): string;

    public function description(): string;

    public function register(): void;

    public function boot(Kernel $kernel): void;

    public function modifySchema(array $schema, string $resourceSlug): array;

    public function modifyQuery(Builder $query, string $resourceSlug): Builder;

    public function modifyAction(array $actionSchema, string $resourceSlug): array;

    public function navigationItems(): array;

    /**
     * Returns the config schema definition for dynamic config UI rendering.
     * Each key maps to a form field definition (type, label, default, etc.).
     * Return empty array if the plugin does not expose config.
     *
     * @return array<int, array{name: string, type: string, label: string, required?: bool, default?: mixed, hint?: string, options?: array<string, string>}>
     */
    public function configSchema(): array;
}
