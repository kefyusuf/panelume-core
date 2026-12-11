<?php

declare(strict_types=1);

namespace Panelume\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Panelume\Panel\PanelConfigurationException;
use Panelume\Resources\Resource;
use Panelume\Resources\ResourceRegistry;
use Throwable;

class ResourceDiscovery
{
    public function __construct(
        private ResourceRegistry $registry,
        private AppClassLocator $locator,
        private ?YamlResourceLoader $yamlLoader = null,
    ) {}

    /** @param array{classes: list<string>, yaml: list<array{file: string, definition: array}>}|null $manifest */
    public function discover(?array $manifest = null): void
    {
        $this->discoverFromConfig();
        $manifest ??= $this->scan();
        foreach ($manifest['classes'] as $class) {
            $this->registerClass($class);
        }
        $this->registerYaml($manifest['yaml']);
    }

    /** @return array{classes: list<string>, yaml: list<array{file: string, definition: array}>} */
    public function scan(): array
    {
        $loader = $this->yamlLoader ??= new YamlResourceLoader;

        return [
            'classes' => $this->scanClasses(),
            'yaml' => $loader->scan(app_path('Panelume/Resources')),
        ];
    }

    private function discoverFromConfig(): void
    {
        $classes = config('fastpanel.resources', []);
        if (!is_array($classes)) {
            return;
        }

        foreach ($classes as $class) {
            $this->registerClass($class);
        }
    }

    private function scanClasses(): array
    {
        $directory = app_path('Panelume/Resources');
        if (!File::isDirectory($directory)) {
            return [];
        }

        $classes = [];
        foreach (File::files($directory) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $class = $this->locator->resolveSubclassFromFile($file, Resource::class);
            if ($class === null) {
                continue;
            }

            $classes[] = $class;
        }

        return $classes;
    }

    /**
     * Declarative *.yaml resources in the same discovery directory. Uses the
     * same fail-loud contract as the PHP path.
     */
    private function registerYaml(array $declarations): void
    {
        $loader = $this->yamlLoader ??= new YamlResourceLoader;

        foreach ($loader->buildDeclarations($declarations) as $resource) {
            try {
                $this->registry->register($resource);
            } catch (Throwable $exception) {
                $slug = $resource->slug();

                throw new PanelConfigurationException(
                    "Panelume declarative resource [{$slug}] registration failed: {$exception->getMessage()}",
                    previous: $exception,
                );
            }
        }
    }

    private function registerClass(string $class): void
    {
        if (!class_exists($class) || !is_subclass_of($class, Resource::class)) {
            return;
        }

        try {
            $resource = app($class);
        } catch (Throwable $exception) {
            Log::warning('fastpanel.discovery.resource_failed', ['class' => $class, 'exception' => $exception]);

            return;
        }

        try {
            $this->registry->register($resource);
        } catch (Throwable $exception) {
            $slug = null;
            try {
                $candidate = $resource->slug();
                $slug = $candidate !== '' ? $candidate : null;
            } catch (Throwable) {
                // Preserve the original registration failure as the actionable cause.
            }
            $identity = $slug === null ? $class : "{$class} (slug: {$slug})";

            throw new PanelConfigurationException(
                "Panelume resource [{$identity}] registration failed: {$exception->getMessage()}",
                previous: $exception,
            );
        }
    }
}
