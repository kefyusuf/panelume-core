<?php

declare(strict_types=1);

namespace Panelume\Schema;

use Panelume\Actions\Action;
use Panelume\Contracts\HasRelationManagers;
use Panelume\Http\Middleware\CacheSchema;
use Panelume\Plugins\PluginRegistry;
use Panelume\Relations\RelationManager;
use Panelume\RendererPlugins\RendererPluginManifest;
use Panelume\Resources\Resource;
use Panelume\State\TransitionCompiler;
use Panelume\Support\PanelPath;
use Panelume\Support\ResourceAuthorizer;

class SchemaCompiler
{
    public function __construct(
        private ?PluginRegistry $pluginRegistry = null,
        private ?ResourceAuthorizer $authorizer = null,
        private ?SchemaCacheAdapter $cache = null,
    ) {
        $this->pluginRegistry ??= app(PluginRegistry::class);
        $this->authorizer ??= new ResourceAuthorizer;
        $this->cache ??= new SchemaCacheAdapter;
    }

    public function compileInfolist(Resource $resource, ?string $prefix = null): array
    {
        $infolist = $resource->getInfolist();

        $schema = [
            'schemaVersion' => SchemaVersion::current(),
            'resource' => $resource->slug(),
            'endpoints' => [
                'data' => PanelPath::url("api/{$resource->slug()}", $prefix),
            ],
            ...($infolist ? $infolist->toSchema() : ['entries' => []]),
        ];

        return $this->pluginRegistry->applySchemaHooks($schema, $resource->slug());
    }

    public function compile(Resource $resource, ?string $prefix = null): array
    {
        $schema = [
            'schemaVersion' => SchemaVersion::current(),
            'resource' => [
                'slug' => $resource->slug(),
                'label' => $resource->navigationLabel(),
            ],
            'endpoints' => [
                'schema' => PanelPath::url("schema/{$resource->slug()}", $prefix),
                'table' => PanelPath::url("schema/{$resource->slug()}/table", $prefix),
                'data' => PanelPath::url("api/{$resource->slug()}", $prefix),
            ],
            'relations' => $this->compileRelations($resource),
        ];

        $states = TransitionCompiler::compile($resource);
        if ($states !== []) {
            $schema['states'] = $states;
        }

        $schema['rendererPlugins'] = $this->rendererPlugins();
        if ($schema['rendererPlugins'] === []) {
            unset($schema['rendererPlugins']);
        }

        $nested = $resource->getNested();
        if ($nested !== null && $nested->parentRelationship() !== '') {
            $schema['nested'] = $nested->toSchema();
        }

        return $this->pluginRegistry->applySchemaHooks($schema, $resource->slug());
    }

    public function compileBase(Resource $resource, ?string $tenantId = null): array
    {
        $cacheKey = static::tableCacheKey($resource->slug(), $tenantId);

        return $this->cache->remember($cacheKey, function () use ($resource) {
            return $this->finishTableSchema($this->assembleTableSchema($resource), $resource);
        });
    }

    public function compileTable(Resource $resource): array
    {
        $schema = $this->applyTableHooks($this->assembleTableSchema($resource), $resource);

        return $this->finishTableSchema($schema, $resource);
    }

    public function decorateTableForUser(array $baseSchema, Resource $resource, ?object $user, ?string $permissionPrefix = null): array
    {
        $states = $baseSchema['states'] ?? [];
        $schema = $this->applyTableHooks($baseSchema, $resource);
        $schema = $this->applyTableStates($schema, $states);
        if (isset($baseSchema['rendererPlugins'])) {
            $schema['rendererPlugins'] = $baseSchema['rendererPlugins'];
        } else {
            unset($schema['rendererPlugins']);
        }
        if (isset($baseSchema['nested'])) {
            $schema['nested'] = $baseSchema['nested'];
        }

        return $this->decorateForUser($schema, $resource, $user, $permissionPrefix);
    }

    private function assembleTableSchema(Resource $resource): array
    {
        $table = $resource->getTable();

        $schema = [
            'schemaVersion' => SchemaVersion::current(),
            'resource' => $resource->slug(),
            ...$table->toSchema(),
        ];

        // Resource-level actions() are the lifecycle action surface for the
        // table row UI; merge them when the Table itself does not declare any.
        $resourceActions = [];
        foreach ($resource->actions() as $action) {
            if ($action instanceof Action) {
                $resourceActions[] = $action->toSchema();
            }
        }
        if ($resourceActions !== [] && empty($schema['actions'])) {
            $schema['actions'] = $resourceActions;
        }

        return $schema;
    }

    private function applyTableHooks(array $schema, Resource $resource): array
    {
        $schema = $this->pluginRegistry->applySchemaHooks($schema, $resource->slug());
        if (isset($schema['actions'])) {
            $schema['actions'] = $this->pluginRegistry->applyActionHooks($schema['actions'], $resource->slug());
        }

        return $schema;
    }

    private function applyTableStates(array $schema, array $states): array
    {
        if ($states === []) {
            return $schema;
        }

        $schema['states'] = $states;
        if (isset($schema['actions']) && is_array($schema['actions'])) {
            foreach ($schema['actions'] as $index => $actionSchema) {
                $name = is_array($actionSchema) ? ($actionSchema['name'] ?? null) : null;
                if (! is_string($name)) {
                    continue;
                }

                $transition = TransitionCompiler::transitionForAction($states, $name);
                if ($transition !== null) {
                    $schema['actions'][$index]['transition'] = $transition;
                }
            }
        }

        return $schema;
    }

    private function finishTableSchema(array $schema, Resource $resource): array
    {
        $schema = $this->applyTableStates($schema, TransitionCompiler::compile($resource));

        $schema['rendererPlugins'] = $this->rendererPlugins();
        if ($schema['rendererPlugins'] === []) {
            unset($schema['rendererPlugins']);
        }

        $nested = $resource->getNested();
        if ($nested !== null && $nested->parentRelationship() !== '') {
            $schema['nested'] = $nested->toSchema();
        }

        return $schema;
    }

    public function compileForm(Resource $resource): array
    {
        $form = $resource->getForm();
        $steps = $form?->getSteps();
        $plugins = $this->rendererPlugins();

        if ($steps !== null) {
            $wizard = [
                'schemaVersion' => SchemaVersion::current(),
                'resource' => $resource->slug(),
                'type' => 'wizard',
                'steps' => array_map(fn ($step) => $step->toSchema(), $steps),
            ];
            if ($plugins !== []) {
                $wizard['rendererPlugins'] = $plugins;
            }

            return $wizard;
        }

        $schema = [
            'schemaVersion' => SchemaVersion::current(),
            'resource' => $resource->slug(),
            ...($form ? $form->toSchema() : ['fields' => []]),
        ];
        if ($plugins !== []) {
            $schema['rendererPlugins'] = $plugins;
        }

        return $schema;
    }

    /**
     * Valid renderer plugin manifests from config (B2). Invalid entries are
     * skipped so a bad plugin cannot take down schema compilation (D2).
     *
     * @return list<array<string, mixed>>
     */
    private function rendererPlugins(): array
    {
        try {
            $configured = config('fastpanel.renderer_plugins', []);
        } catch (\Throwable) {
            // Pure unit tests may boot SchemaCompiler without the config repository.
            return [];
        }

        if (! is_array($configured)) {
            return [];
        }

        $plugins = [];
        foreach ($configured as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            try {
                $plugins[] = RendererPluginManifest::fromArray($entry)->toArray();
            } catch (\Throwable) {
                continue;
            }
        }

        return $plugins;
    }

    /** @param mixed $user */
    public function decorateForUser(
        array $baseSchema,
        Resource $resource,
        $user,
        ?string $permissionPrefix = null
    ): array {
        $schema = $baseSchema;

        if ($user) {
            $schema['userCan'] = $this->authorizer->capabilities(
                $user,
                $resource,
                $permissionPrefix,
            );
        }

        return $schema;
    }

    /**
     * Single source of truth for the compiled-table cache key. The plugin
     * signature includes name + version + config revision so enable/disable,
     * upgrades, and config changes land on a fresh key (E3, c5).
     */
    public static function tableCacheKey(string $slug, ?string $tenantId = null): string
    {
        try {
            $registry = app(PluginRegistry::class);
            $parts = [];
            foreach ($registry->getEnabledPlugins() as $plugin) {
                $name = $plugin->name();
                $version = $plugin->version();
                $config = $registry->getConfig($name);
                $configHash = substr(sha1((string) json_encode($config)), 0, 8);
                $parts[] = "{$name}@{$version}#{$configHash}";
            }
            sort($parts);
            $signature = substr(md5(implode('|', $parts)), 0, 8);
        } catch (\Throwable) {
            $signature = 'noplugins';
        }

        return CacheSchema::key($slug, 'table', $tenantId).':'.$signature;
    }

    private function compileRelations(Resource $resource): array
    {
        if (!$resource instanceof HasRelationManagers) {
            return [];
        }

        return array_map(
            fn (RelationManager $relationManager) => [
                'slug' => $relationManager->slug,
                'label' => $relationManager->label(),
                'schema' => [
                    'table' => $relationManager->table()->toSchema(),
                    'form' => $relationManager->form()->toSchema(),
                    'actions' => array_map(
                        fn ($action) => method_exists($action, 'toSchema') ? $action->toSchema() : $action,
                        $relationManager->actions()
                    ),
                ],
            ],
            array_values(array_filter(
                $resource->relations(),
                fn ($relation) => $relation instanceof RelationManager
            ))
        );
    }
}
