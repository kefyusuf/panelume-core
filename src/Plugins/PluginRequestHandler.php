<?php

declare(strict_types=1);

namespace Panelume\Plugins;

use Illuminate\Http\JsonResponse;
use Panelume\Contracts\Plugin;

class PluginRequestHandler
{
    public function __construct(private PluginRegistry $pluginRegistry) {}

    public function index(bool $includeConfig = false): JsonResponse
    {
        $plugins = array_map(
            fn (Plugin $plugin) => $this->pluginSummary($plugin, $includeConfig),
            $this->pluginRegistry->getPlugins(),
        );

        return response()->json(['plugins' => array_values($plugins)]);
    }

    public function toggle(string $name, bool $enabled): JsonResponse
    {
        $this->resolvePlugin($name);

        $this->pluginRegistry->setEnabled($name, $enabled);

        return response()->json(['success' => true, 'name' => $name, 'enabled' => $enabled]);
    }

    public function configSchema(string $name): JsonResponse
    {
        return response()->json(['schema' => $this->resolvePlugin($name)->configSchema()]);
    }

    public function showConfig(string $name): JsonResponse
    {
        $this->resolvePlugin($name);

        return response()->json(['config' => $this->pluginRegistry->getConfig($name)]);
    }

    public function storeConfig(string $name, array $config): JsonResponse
    {
        $this->resolvePlugin($name);
        $this->pluginRegistry->setConfig($name, $config);

        return response()->json(['success' => true, 'config' => $this->pluginRegistry->getConfig($name)]);
    }

    public function lifecycle(string $name): JsonResponse
    {
        $info = $this->pluginRegistry->getLifecycleInfo($name);

        if (!$info) {
            abort(404);
        }

        return response()->json($info);
    }

    private function pluginSummary(Plugin $plugin, bool $includeConfig): array
    {
        $name = $plugin->name();
        $config = $this->pluginRegistry->getConfig($name);

        $summary = [
            'name' => $name,
            'version' => $plugin->version(),
            'description' => $plugin->description(),
            'enabled' => $this->pluginRegistry->isEnabled($name),
            'configurable' => !empty($plugin->configSchema()),
            'has_config' => !empty($config),
        ];

        if ($includeConfig) {
            $summary['config'] = $config;
        }

        return $summary;
    }

    private function resolvePlugin(string $name): Plugin
    {
        $plugin = $this->pluginRegistry->getPlugin($name);

        if (!$plugin) {
            abort(404);
        }

        return $plugin;
    }
}
