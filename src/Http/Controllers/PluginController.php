<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Panelume\Plugins\PluginRegistry;
use Panelume\Plugins\PluginRequestHandler;

class PluginController extends Controller
{
    public function __construct(
        private PluginRegistry $pluginRegistry,
        private ?PluginRequestHandler $pluginRequestHandler = null,
    ) {
        $this->pluginRequestHandler ??= new PluginRequestHandler($this->pluginRegistry);
    }

    public function index(): JsonResponse
    {
        return $this->pluginRequestHandler->index(
            includeConfig: Gate::has('manageFastPanelPlugins') && Gate::allows('manageFastPanelPlugins'),
        );
    }

    public function toggle(string $name): JsonResponse
    {
        $enabled = request('enabled', true);

        return $this->pluginRequestHandler->toggle($name, (bool) $enabled);
    }

    public function configSchema(string $name): JsonResponse
    {
        return $this->pluginRequestHandler->configSchema($name);
    }

    public function showConfig(string $name): JsonResponse
    {
        return $this->pluginRequestHandler->showConfig($name);
    }

    public function storeConfig(string $name): JsonResponse
    {
        return $this->pluginRequestHandler->storeConfig($name, request()->all());
    }

    public function lifecycle(string $name): JsonResponse
    {
        return $this->pluginRequestHandler->lifecycle($name);
    }
}
