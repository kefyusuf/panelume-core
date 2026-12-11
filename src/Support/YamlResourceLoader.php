<?php

declare(strict_types=1);

namespace Panelume\Support;

use Illuminate\Support\Facades\File;
use Panelume\Panel\PanelConfigurationException;
use Panelume\Resources\ArrayResource;
use Panelume\Resources\Resource as PanelResource;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Loads declarative resource definitions from YAML files dropped into
 * app/Panelume/Resources — the "no PHP" adoption path. Each file holds a
 * single definition, a list of definitions, or a "resources" key listing
 * them. Failures are loud, matching the PHP discovery contract.
 */
class YamlResourceLoader
{
    /**
     * @return list<PanelResource>
     */
    public function load(string $directory): array
    {
        return $this->buildDeclarations($this->scan($directory));
    }

    /** @return list<array{file: string, definition: array}> */
    public function scan(string $directory): array
    {
        if (! is_dir($directory)) {
            return [];
        }

        $declarations = [];
        foreach (File::files($directory) as $file) {
            if (in_array($file->getExtension(), ['yaml', 'yml'], true)) {
                array_push($declarations, ...$this->scanFile($file->getPathname()));
            }
        }

        return $declarations;
    }

    /**
     * @param  list<array{file: string, definition: array}>  $declarations
     * @return list<PanelResource>
     */
    public function buildDeclarations(array $declarations): array
    {
        return array_map(
            fn (array $declaration): PanelResource => $this->build($declaration['definition'], $declaration['file']),
            $declarations,
        );
    }

    /**
     * @return list<PanelResource>
     */
    public function loadFromAppPath(): array
    {
        return $this->load(app_path('Panelume/Resources'));
    }

    /**
     * @return list<array{file: string, definition: array}>
     */
    private function scanFile(string $path): array
    {
        $file = basename($path);

        try {
            $parsed = Yaml::parseFile($path);
        } catch (ParseException $exception) {
            throw new PanelConfigurationException(
                "Panelume declarative resource [{$file}] is not valid YAML: {$exception->getMessage()}",
                previous: $exception,
            );
        }

        if (! is_array($parsed)) {
            throw new PanelConfigurationException(
                "Panelume declarative resource [{$file}] must parse to a resource definition map."
            );
        }

        $definitions = [];

        if (isset($parsed['resources']) && is_array($parsed['resources'])) {
            $definitions = $parsed['resources'];
        } elseif (array_is_list($parsed)) {
            $definitions = $parsed;
        } else {
            $definitions = [$parsed];
        }

        return array_map(function ($definition) use ($file): array {
            if (! is_array($definition)) {
                throw new PanelConfigurationException(
                    "Panelume declarative resource [{$file}]: every resource definition must be a map.",
                );
            }

            return ['file' => $file, 'definition' => $definition];
        }, $definitions);
    }

    /**
     * @param  mixed  $definition
     */
    private function build($definition, string $file): PanelResource
    {
        if (! is_array($definition)) {
            throw new PanelConfigurationException(
                "Panelume declarative resource [{$file}]: every resource definition must be a map."
            );
        }

        try {
            return ArrayResource::fromDefinition($definition);
        } catch (PanelConfigurationException $exception) {
            throw new PanelConfigurationException(
                "Panelume declarative resource [{$file}]: {$exception->getMessage()}",
                previous: $exception,
            );
        }
    }
}
