<?php

declare(strict_types=1);

namespace Panelume\Schema;

use Panelume\Schema\Contracts\Schemaable;

/**
 * @phpstan-consistent-constructor
 */
abstract class Schema implements Schemaable
{
    protected array $components = [];

    protected ?int $columns = null;

    public static function make(): static
    {
        return new static;
    }

    public function components(array $components): static
    {
        $this->components = array_values($components);

        return $this;
    }

    /** @param mixed $components */
    public function add(...$components): static
    {
        foreach ($components as $component) {
            $this->components[] = $component;
        }

        return $this;
    }

    public function columns(int $columns): static
    {
        $this->columns = $columns;

        return $this;
    }

    public function getComponents(): array
    {
        return $this->components;
    }

    public function getColumns(): ?int
    {
        return $this->columns;
    }

    public function getSteps(): ?array
    {
        return null;
    }

    protected function normalizeComponents(): array
    {
        return array_values(array_map(
            fn ($component) => $this->normalizeComponent($component),
            $this->components
        ));
    }

    /** @param mixed $component */
    protected function normalizeComponent($component): array
    {
        if (is_array($component)) {
            return $component;
        }

        if (is_object($component) && method_exists($component, 'toSchema')) {
            $schema = $component->toSchema();

            return is_array($schema) ? $schema : [];
        }

        return [];
    }

    abstract public function toSchema(): array;
}
