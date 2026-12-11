<?php

declare(strict_types=1);

namespace Panelume\RendererPlugins;

use InvalidArgumentException;

/**
 * Bounded renderer contribution manifest (RENDER-01).
 * Integrity is optional and is not a trust signal.
 */
final class RendererPluginManifest
{
    /**
     * @param  list<array{type: string, element: string}>  $fieldTypes
     * @param  list<array{type: string, element: string}>  $columnTypes
     * @param  list<array{url: string, integrity?: string}>  $assets
     * @param  list<string>  $capabilities
     */
    private function __construct(
        private string $id,
        private string $name,
        private string $version,
        private string $renderer,
        private string $rendererRange,
        private array $fieldTypes,
        private array $columnTypes,
        private array $assets,
        private array $capabilities,
    ) {}

    public static function fromArray(array $payload): self
    {
        $id = self::requireString($payload, 'id');
        $name = self::requireString($payload, 'name');
        $version = self::requireString($payload, 'version');
        $renderer = self::requireString($payload, 'renderer');
        $rendererRange = self::requireString($payload, 'rendererRange');

        $contributes = $payload['contributes'] ?? null;
        if (! is_array($contributes)) {
            throw new InvalidArgumentException('Renderer plugin manifest requires contributes.');
        }

        $fieldTypes = self::contributionList($contributes, 'fieldTypes');
        $columnTypes = self::contributionList($contributes, 'columnTypes');

        if ($fieldTypes === [] && $columnTypes === []) {
            throw new InvalidArgumentException(
                "Renderer plugin [{$id}] must contribute at least one field or column type."
            );
        }

        $assetsRaw = $payload['assets'] ?? [];
        if (! is_array($assetsRaw) || $assetsRaw === []) {
            throw new InvalidArgumentException("Renderer plugin [{$id}] requires at least one asset.");
        }

        $assets = [];
        foreach ($assetsRaw as $index => $asset) {
            if (! is_array($asset) || ! isset($asset['url']) || ! is_string($asset['url']) || $asset['url'] === '') {
                throw new InvalidArgumentException(
                    "Renderer plugin [{$id}] asset [{$index}] is missing url."
                );
            }
            $entry = ['url' => $asset['url']];
            if (isset($asset['integrity']) && is_string($asset['integrity'])) {
                $entry['integrity'] = $asset['integrity'];
            }
            $assets[] = $entry;
        }

        $capabilities = [];
        foreach (($payload['capabilities'] ?? []) as $capability) {
            if (is_string($capability)) {
                $capabilities[] = $capability;
            }
        }

        return new self(
            $id,
            $name,
            $version,
            $renderer,
            $rendererRange,
            $fieldTypes,
            $columnTypes,
            $assets,
            $capabilities,
        );
    }

    public function id(): string
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function version(): string
    {
        return $this->version;
    }

    public function renderer(): string
    {
        return $this->renderer;
    }

    public function rendererRange(): string
    {
        return $this->rendererRange;
    }

    /** @return list<array{type: string, element: string}> */
    public function fieldTypes(): array
    {
        return $this->fieldTypes;
    }

    /** @return list<array{type: string, element: string}> */
    public function columnTypes(): array
    {
        return $this->columnTypes;
    }

    /** @return list<array{url: string, integrity?: string}> */
    public function assets(): array
    {
        return $this->assets;
    }

    /** @return list<string> */
    public function capabilities(): array
    {
        return $this->capabilities;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'version' => $this->version,
            'renderer' => $this->renderer,
            'rendererRange' => $this->rendererRange,
            'contributes' => [
                'fieldTypes' => $this->fieldTypes,
                'columnTypes' => $this->columnTypes,
            ],
            'assets' => $this->assets,
            'capabilities' => $this->capabilities,
        ];
    }

    private static function requireString(array $payload, string $key): string
    {
        $value = $payload[$key] ?? null;
        if (! is_string($value) || $value === '') {
            throw new InvalidArgumentException("Renderer plugin manifest requires {$key}.");
        }

        return $value;
    }

    /** @return list<array{type: string, element: string}> */
    private static function contributionList(array $contributes, string $key): array
    {
        $list = $contributes[$key] ?? [];
        if (! is_array($list)) {
            return [];
        }

        $result = [];
        foreach ($list as $item) {
            if (! is_array($item)) {
                continue;
            }
            $type = $item['type'] ?? null;
            $element = $item['element'] ?? null;
            if (is_string($type) && $type !== '' && is_string($element) && $element !== '') {
                $result[] = ['type' => $type, 'element' => $element];
            }
        }

        return $result;
    }
}
