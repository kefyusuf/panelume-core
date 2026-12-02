<?php

declare(strict_types=1);

namespace Panelume\Plugins;

use Illuminate\Database\Eloquent\Builder;
use Panelume\Contracts\Plugin;
use Panelume\Contracts\ProvidesAction;
use Panelume\Contracts\ProvidesConfig;
use Panelume\Contracts\ProvidesNavigation;
use Panelume\Contracts\ProvidesQuery;
use Panelume\Contracts\ProvidesSchema;
use ReflectionClass;
use ReflectionMethod;

/**
 * Adapts the legacy 10-method Plugin contract onto typed contribution
 * interfaces without requiring plugin authors to rewrite immediately (A3, c2).
 *
 * @deprecated Compatibility machinery — new plugins should implement the typed
 * Panelume\Contracts\Provides* interfaces directly. See docs/adr/ADR-0005-canonical-seams.md.
 */
class LegacyPluginAdapter implements ProvidesAction, ProvidesConfig, ProvidesNavigation, ProvidesQuery, ProvidesSchema
{
    private const HOOK_METHODS = [
        'modifySchema',
        'modifyQuery',
        'modifyAction',
        'navigationItems',
        'configSchema',
    ];

    /** @var array<string, bool>|null */
    private ?array $overridden = null;

    public function __construct(private Plugin $plugin) {}

    public function plugin(): Plugin
    {
        return $this->plugin;
    }

    public function name(): string
    {
        return $this->plugin->name();
    }

    public function version(): string
    {
        return $this->plugin->version();
    }

    public function description(): string
    {
        return $this->plugin->description();
    }

    public function appliesSchema(): bool
    {
        return $this->isOverridden('modifySchema');
    }

    public function appliesQuery(): bool
    {
        return $this->isOverridden('modifyQuery');
    }

    public function appliesAction(): bool
    {
        return $this->isOverridden('modifyAction');
    }

    public function appliesNavigation(): bool
    {
        return $this->isOverridden('navigationItems');
    }

    public function appliesConfig(): bool
    {
        return $this->isOverridden('configSchema');
    }

    public function modifySchema(array $schema, string $resourceSlug): array
    {
        return $this->plugin->modifySchema($schema, $resourceSlug);
    }

    public function schemaPanels(): ?array
    {
        return null;
    }

    public function modifyQuery(Builder $query, string $resourceSlug): Builder
    {
        return $this->plugin->modifyQuery($query, $resourceSlug);
    }

    public function queryPanels(): ?array
    {
        return null;
    }

    public function modifyAction(array $actionSchema, string $resourceSlug): array
    {
        return $this->plugin->modifyAction($actionSchema, $resourceSlug);
    }

    public function actionPanels(): ?array
    {
        return null;
    }

    public function navigationItems(): array
    {
        return $this->plugin->navigationItems();
    }

    public function navigationPanels(): ?array
    {
        return null;
    }

    public function configSchema(): array
    {
        return $this->plugin->configSchema();
    }

    public function configRevision(): string
    {
        return sha1((string) json_encode($this->configSchema()));
    }

    private function isOverridden(string $method): bool
    {
        $this->overridden ??= $this->detectOverridden();

        return $this->overridden[$method] ?? false;
    }

    /** @return array<string, bool> */
    private function detectOverridden(): array
    {
        $result = array_fill_keys(self::HOOK_METHODS, false);
        $ref = new ReflectionClass($this->plugin);
        $baseName = BasePlugin::class;

        foreach (self::HOOK_METHODS as $method) {
            if (! $ref->hasMethod($method)) {
                continue;
            }

            $reflectionMethod = new ReflectionMethod($this->plugin, $method);
            $declaring = $reflectionMethod->getDeclaringClass()->getName();

            // Overridden when not declared by BasePlugin (or when BasePlugin is not a parent).
            $result[$method] = $declaring !== $baseName;
        }

        return $result;
    }
}
