<?php

declare(strict_types=1);

namespace Panelume\Plugins;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Eloquent\Builder;
use Panelume\Contracts\Plugin;

abstract class BasePlugin implements Plugin
{
    public function register(): void {}

    public function boot(Kernel $kernel): void {}

    public function modifySchema(array $schema, string $resourceSlug): array
    {
        return $schema;
    }

    public function modifyQuery(Builder $query, string $resourceSlug): Builder
    {
        return $query;
    }

    public function modifyAction(array $actionSchema, string $resourceSlug): array
    {
        return $actionSchema;
    }

    public function navigationItems(): array
    {
        return [];
    }

    public function configSchema(): array
    {
        return [];
    }
}
