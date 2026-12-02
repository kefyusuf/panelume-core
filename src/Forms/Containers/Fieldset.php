<?php

declare(strict_types=1);

namespace Panelume\Forms\Containers;

use Panelume\Schema\Contracts\Schemaable;

class Fieldset implements Schemaable
{
    private string $label;

    private ?string $description = null;

    private array $components = [];

    private ?int $columns = null;

    private bool $collapsible = false;

    private bool $collapsed = false;

    final public function __construct(string $label)
    {
        $this->label = $label;
    }

    public static function make(string $label): static
    {
        return new static($label);
    }

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function description(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function collapsible(bool $collapsible = true): static
    {
        $this->collapsible = $collapsible;

        return $this;
    }

    public function collapsed(bool $collapsed = true): static
    {
        $this->collapsed = $collapsed;

        return $this;
    }

    public function schema(array $components): static
    {
        $this->components = array_values($components);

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

    public function toSchema(): array
    {
        return [
            'type' => 'fieldset',
            'label' => $this->label,
            'description' => $this->description,
            'columns' => $this->columns,
            'collapsible' => $this->collapsible,
            'collapsed' => $this->collapsed,
            'fields' => $this->normalizeComponents(),
        ];
    }

    private function normalizeComponents(): array
    {
        return array_values(array_map(
            fn ($component) => $this->normalizeComponent($component),
            $this->components
        ));
    }

    private function normalizeComponent(mixed $component): array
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
}
