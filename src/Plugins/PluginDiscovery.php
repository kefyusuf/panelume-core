<?php

declare(strict_types=1);

namespace Panelume\Plugins;

use Illuminate\Container\Container;
use Illuminate\Support\Facades\File;
use Panelume\Contracts\Plugin as PluginContract;
use Panelume\Support\AppClassLocator;

class PluginDiscovery
{
    public function __construct(
        private PluginRegistry $registry,
        private AppClassLocator $locator
    ) {}

    /** @param list<string>|null $classes */
    public function discover(?array $classes = null): void
    {
        foreach ($classes ?? $this->scan() as $class) {
            $this->registerClass($class);
        }
    }

    /** @return list<string> */
    public function scan(): array
    {
        return [...$this->scanFilesystem(), ...$this->scanComposer()];
    }

    private function scanFilesystem(): array
    {
        $directory = app_path('Panelume/Plugins');
        if (! File::isDirectory($directory)) {
            return [];
        }

        $classes = [];
        foreach (File::files($directory) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $class = $this->locator->resolveSubclassFromFile($file, PluginContract::class);
            if ($class !== null) {
                $classes[] = $class;
            }
        }

        return $classes;
    }

    private function scanComposer(): array
    {
        $installed = base_path('vendor/composer/installed.json');
        if (! File::exists($installed)) {
            return [];
        }

        try {
            $metadata = json_decode(File::get($installed), true, 512, JSON_THROW_ON_ERROR);
            $packages = $metadata['packages'] ?? $metadata;
            if (! is_array($packages)) {
                throw new \UnexpectedValueException('Composer package metadata must contain a package list.');
            }

            $classes = [];
            foreach ($packages as $package) {
                if (($package['type'] ?? '') !== 'fastpanel-plugin') {
                    continue;
                }
                foreach ($package['extra']['fastpanel']['plugins'] ?? [] as $class) {
                    if (is_string($class)) {
                        $classes[] = $class;
                    }
                }
            }

            return $classes;
        } catch (\Throwable $exception) {
            $this->log('warning', 'fastpanel.discovery.composer_failed', ['exception' => $exception]);

            return [];
        }
    }

    private function registerClass(string $class): void
    {
        if (!class_exists($class) || !is_subclass_of($class, PluginContract::class)) {
            return;
        }

        try {
            $this->registry->registerPlugin(app($class));
        } catch (DuplicatePluginException $exception) {
            // A duplicate is an application wiring problem, not a transient
            // one: surface it instead of dropping a plugin silently.
            $this->log('warning', 'fastpanel.plugins.duplicate_skipped', [
                'class' => $class,
                'message' => $exception->getMessage(),
            ]);
        } catch (\Throwable $exception) {
            $this->log('error', 'fastpanel.plugins.registration_failed', [
                'class' => $class,
                'message' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    private function log(string $level, string $event, array $context): void
    {
        $container = Container::getInstance();
        if ($container->bound('log')) {
            $container->make('log')->{$level}($event, $context);
        }
    }
}
