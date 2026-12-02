<?php

declare(strict_types=1);

namespace Panelume\Plugins;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Panelume\Contracts\PanelScoped;
use Panelume\Contracts\Plugin;

class PluginRegistry
{
    private array $plugins = [];

    /** @var array<string, LegacyPluginAdapter> */
    private array $contributions = [];

    private array $columns = [];

    private array $fields = [];

    private array $filters = [];

    private array $actions = [];

    private PluginDiagnostics $diagnostics;

    public function __construct(private ?PluginStateStore $pluginStateStore = null)
    {
        $this->pluginStateStore ??= new PluginStateStore;
        $this->diagnostics = new PluginDiagnostics;
    }

    public function registerPlugin(Plugin $plugin): void
    {
        $name = $plugin->name();

        if (isset($this->plugins[$name])) {
            throw new DuplicatePluginException(
                "Plugin [{$name}] is already registered."
            );
        }

        $this->plugins[$name] = $plugin;
        $this->contributions[$name] = $plugin instanceof LegacyPluginAdapter
            ? $plugin
            : new LegacyPluginAdapter($plugin);

        $plugin->register();
    }

    public function getPlugin(string $name): ?Plugin
    {
        $plugin = $this->plugins[$name] ?? null;

        return $plugin instanceof LegacyPluginAdapter ? $plugin->plugin() : $plugin;
    }

    public function contributionFor(string $name): ?LegacyPluginAdapter
    {
        return $this->contributions[$name] ?? null;
    }

    public function getPlugins(): array
    {
        return $this->plugins;
    }

    public function isEnabled(string $name): bool
    {
        return $this->pluginStateStore->isEnabled($name);
    }

    public function setEnabled(string $name, bool $enabled): void
    {
        $this->pluginStateStore->setEnabled($name, $enabled);
    }

    public function getConfig(string $name): array
    {
        return $this->pluginStateStore->getConfig($name);
    }

    public function bootPlugins(Kernel $kernel): void
    {
        foreach ($this->getEnabledPlugins() as $plugin) {
            $plugin->boot($kernel);
        }
    }

    public function getEnabledPlugins(): array
    {
        return array_filter($this->plugins, fn ($p) => $this->isEnabled($p->name()));
    }

    public function registerColumn(string $type, string $className): void
    {
        $this->columns[$type] = $className;
    }

    public function resolveColumn(string $type): ?string
    {
        return $this->columns[$type] ?? null;
    }

    public function customColumns(): array
    {
        return $this->columns;
    }

    public function registerField(string $type, string $className): void
    {
        $this->fields[$type] = $className;
    }

    public function resolveField(string $type): ?string
    {
        return $this->fields[$type] ?? null;
    }

    public function customFields(): array
    {
        return $this->fields;
    }

    public function registerFilter(string $type, string $className): void
    {
        $this->filters[$type] = $className;
    }

    public function resolveFilter(string $type): ?string
    {
        return $this->filters[$type] ?? null;
    }

    public function customFilters(): array
    {
        return $this->filters;
    }

    public function registerAction(string $type, string $className): void
    {
        $this->actions[$type] = $className;
    }

    public function resolveAction(string $type): ?string
    {
        return $this->actions[$type] ?? null;
    }

    public function customActions(): array
    {
        return $this->actions;
    }

    public function applySchemaHooks(array $schema, string $resourceSlug): array
    {
        foreach ($this->getEnabledPlugins() as $plugin) {
            try {
                $schema = $plugin->modifySchema($schema, $resourceSlug);
            } catch (\Throwable $e) {
                $this->diagnostics->record($plugin->name(), 'modifySchema', $e->getMessage());
            }
        }

        return $schema;
    }

    /**
     * Panel-aware schema hooks (B3). Plugins implementing PanelScoped only
     * apply when the active panel is in their allowlist.
     */
    public function applySchemaHooksForPanel(array $schema, string $resourceSlug, string $panelId): array
    {
        foreach ($this->getEnabledPlugins() as $plugin) {
            if (! $this->pluginAppliesToPanel($plugin, $panelId)) {
                continue;
            }

            try {
                $schema = $plugin->modifySchema($schema, $resourceSlug);
            } catch (\Throwable $e) {
                $this->diagnostics->record($plugin->name(), 'modifySchema', $e->getMessage());
            }
        }

        return $schema;
    }

    public function collectNavigationItemsForPanel(string $panelId): array
    {
        $items = [];
        foreach ($this->getEnabledPlugins() as $plugin) {
            if (! $this->pluginAppliesToPanel($plugin, $panelId)) {
                continue;
            }

            try {
                $items = array_merge($items, $plugin->navigationItems());
            } catch (\Throwable $e) {
                $this->diagnostics->record($plugin->name(), 'navigationItems', $e->getMessage());
            }
        }

        return $items;
    }

    private function pluginAppliesToPanel(Plugin $plugin, string $panelId): bool
    {
        if (! $plugin instanceof PanelScoped) {
            return true;
        }

        $panels = $plugin->panels();

        return $panels === null || in_array($panelId, $panels, true);
    }

    public function applyActionHooks(array $actionSchemas, string $resourceSlug): array
    {
        foreach ($this->getEnabledPlugins() as $plugin) {
            foreach ($actionSchemas as $i => $actionSchema) {
                try {
                    $actionSchemas[$i] = $plugin->modifyAction($actionSchema, $resourceSlug);
                } catch (\Throwable $e) {
                    $this->diagnostics->record($plugin->name(), 'modifyAction', $e->getMessage());
                }
            }
        }

        return $actionSchemas;
    }

    public function diagnostics(): PluginDiagnostics
    {
        return $this->diagnostics;
    }

    public function setConfig(string $name, array $config): void
    {
        $this->assertConfigMatchesSchema($name, $config);
        $this->pluginStateStore->setConfig($name, $config);
    }

    private function assertConfigMatchesSchema(string $name, array $config): void
    {
        $plugin = $this->plugins[$name] ?? null;
        if ($plugin === null) {
            throw new InvalidPluginConfigException("Plugin [{$name}] is not registered.");
        }

        $schema = $plugin->configSchema();
        if ($schema === []) {
            // Legacy freeform config: no declared schema means no key validation.
            return;
        }

        $allowed = [];
        foreach ($schema as $field) {
            $fieldName = is_array($field) ? ($field['name'] ?? null) : null;
            if (is_string($fieldName)) {
                $allowed[$fieldName] = $field;
            }
        }

        foreach (array_keys($config) as $key) {
            if (! isset($allowed[$key])) {
                throw new InvalidPluginConfigException(
                    "Plugin [{$name}] config key [{$key}] is not declared in configSchema()."
                );
            }
        }

        foreach ($allowed as $fieldName => $field) {
            $required = (bool) ($field['required'] ?? false);
            if ($required && ! array_key_exists($fieldName, $config)) {
                throw new InvalidPluginConfigException(
                    "Plugin [{$name}] requires config key [{$fieldName}]."
                );
            }
        }
    }

    public function applyQueryHooks(Builder $query, string $resourceSlug): Builder
    {
        foreach ($this->getEnabledPlugins() as $plugin) {
            try {
                $query = $plugin->modifyQuery($query, $resourceSlug);
            } catch (\Throwable $e) {
                $this->diagnostics->record($plugin->name(), 'modifyQuery', $e->getMessage());
            }
        }

        return $query;
    }

    public function collectNavigationItems(): array
    {
        $items = [];
        foreach ($this->getEnabledPlugins() as $plugin) {
            try {
                $items = array_merge($items, $plugin->navigationItems());
            } catch (\Throwable $e) {
                $this->diagnostics->record($plugin->name(), 'navigationItems', $e->getMessage());
            }
        }

        return $items;
    }

    // -----------------------------------------------------------------------
    //  Lifecycle / introspection
    // -----------------------------------------------------------------------

    /**
     * Get lifecycle info for a single plugin.
     *
     * @return array{name: string, version: string, description: string, enabled: bool, configurable: bool, has_config: bool, hooks_used: string[], registered_at: ?string, updated_at: ?string}|null
     */
    public function getLifecycleInfo(string $name): ?array
    {
        $plugin = $this->plugins[$name] ?? null;
        if (!$plugin) {
            return null;
        }

        $state = $this->pluginStateStore->state($name);

        $registeredAt = null;
        $updatedAt = null;
        if ($state) {
            $createdAt = is_array($state) ? ($state['created_at'] ?? null) : ($state->created_at ?? null);
            $updatedAtRaw = is_array($state) ? ($state['updated_at'] ?? null) : ($state->updated_at ?? null);
            if ($createdAt instanceof Carbon) {
                $registeredAt = $createdAt->toIso8601String();
            }
            if ($updatedAtRaw instanceof Carbon) {
                $updatedAt = $updatedAtRaw->toIso8601String();
            }
        }

        return [
            'name' => $name,
            'version' => $plugin->version(),
            'description' => $plugin->description(),
            'enabled' => $this->isEnabled($name),
            'configurable' => !empty($plugin->configSchema()),
            'has_config' => !empty($this->getConfig($name)),
            'hooks_used' => $this->detectUsedHooks($plugin),
            'config_schema' => $plugin->configSchema(),
            'registered_at' => $registeredAt,
            'updated_at' => $updatedAt,
        ];
    }

    /**
     * Get lifecycle info for all registered plugins.
     *
     * @return array<string, array{name: string, version: string, description: string, enabled: bool, configurable: bool, has_config: bool, hooks_used: string[], registered_at: ?string, updated_at: ?string}>
     */
    public function getAllLifecycleInfo(): array
    {
        $result = [];
        foreach ($this->plugins as $name => $plugin) {
            $result[$name] = $this->getLifecycleInfo($name);
        }

        return $result;
    }

    /**
     * Detect which interface methods a plugin actually overrides from BasePlugin.
     *
     * @return string[]
     */
    public function detectUsedHooks(Plugin $plugin): array
    {
        $hooks = [];
        $ref = new \ReflectionClass($plugin);
        $baseMethods = array_map(
            fn (\ReflectionMethod $m) => $m->getName(),
            (new \ReflectionClass(BasePlugin::class))->getMethods()
        );

        // Only these interface methods count as "hooks"
        $interfaceMethods = [
            'modifySchema', 'modifyQuery', 'modifyAction',
            'register', 'boot', 'navigationItems', 'configSchema',
        ];

        foreach ($ref->getMethods() as $method) {
            $name = $method->getName();
            // Skip if declared in BasePlugin (not overridden)
            if ($method->getDeclaringClass()->getName() === BasePlugin::class) {
                continue;
            }
            // Only count interface methods
            if (!in_array($name, $interfaceMethods, true)) {
                continue;
            }
            $hooks[] = $name;
        }

        return $hooks;
    }

    /**
     * Approximate route count for a plugin by inspecting routes registered
     * in the Laravel router that contain the plugin name in their action.
     */
    public function getRouteCount(Plugin $plugin): int
    {
        try {
            $router = app('router');
            $routes = $router->getRoutes()->getRoutes();
            $count = 0;
            $name = $plugin->name();
            foreach ($routes as $route) {
                $action = $route->getAction('uses');
                $actionName = is_string($action) ? $action : (is_array($action) ? ($action[1] ?? '') : '');
                // Heuristic: match routes whose action references the plugin class
                if (str_contains($actionName, $name)) {
                    $count++;
                }
            }

            return $count;
        } catch (\Exception $e) {
            return 0;
        }
    }
}
