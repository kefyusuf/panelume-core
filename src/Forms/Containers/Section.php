<?php

declare(strict_types=1);

namespace Panelume\Forms\Containers;

use Illuminate\Support\Facades\Log;
use Panelume\Schema\Contracts\Schemaable;

class Section implements Schemaable
{
    private string $heading;

    private ?string $description = null;

    private array $components = [];

    private ?int $columns = null;

    private ?string $icon = null;

    private bool $collapsible = false;

    private bool $collapsed = false;

    private ?\Closure $hidden = null;

    final public function __construct(string $heading)
    {
        $this->heading = $heading;
    }

    public static function make(string $heading): static
    {
        return new static($heading);
    }

    public function heading(string $heading): static
    {
        $this->heading = $heading;

        return $this;
    }

    public function description(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function icon(?string $icon): static
    {
        $this->icon = $icon;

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

    public function hidden(\Closure $fn): static
    {
        $this->hidden = $fn;

        return $this;
    }

    public function isHidden(mixed $record): bool
    {
        if ($this->hidden === null || $record === null) {
            return false;
        }
        try {
            return (bool) ($this->hidden)($record);
        } catch (\Throwable $e) {
            Log::warning('Section::isHidden closure threw', [
                'section' => $this->heading,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function getComponents(): array
    {
        return $this->components;
    }

    public function toSchema(mixed $record = null): array
    {
        return [
            'type' => 'section',
            'heading' => $this->heading,
            'description' => $this->description,
            'icon' => $this->icon,
            'columns' => $this->columns,
            'collapsible' => $this->collapsible,
            'collapsed' => $this->collapsed,
            'hidden' => $this->isHidden($record),
            'fields' => $this->normalizeComponents($record),
        ];
    }

    private function normalizeComponents(mixed $record = null): array
    {
        return array_values(array_map(
            fn ($component) => $this->normalizeComponent($component, $record),
            $this->components
        ));
    }

    private function normalizeComponent(mixed $component, mixed $record = null): array
    {
        if (is_array($component)) {
            return $component;
        }

        if (is_object($component) && method_exists($component, 'toSchema')) {
            $schema = $component->toSchema($record);

            return is_array($schema) ? $schema : [];
        }

        return [];
    }
}
