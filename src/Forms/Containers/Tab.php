<?php

declare(strict_types=1);

namespace Panelume\Forms\Containers;

use Illuminate\Support\Facades\Log;
use Panelume\Schema\Contracts\Schemaable;

class Tab implements Schemaable
{
    private string $label;

    private ?string $icon = null;

    private ?string $badge = null;

    private array $components = [];

    private ?int $columns = null;

    private ?\Closure $visibleWhen = null;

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

    public function icon(?string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function badge(?string $badge): static
    {
        $this->badge = $badge;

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

    public function visibleWhen(\Closure $fn): static
    {
        $this->visibleWhen = $fn;

        return $this;
    }

    public function isVisible(mixed $record): bool
    {
        if ($this->visibleWhen === null || $record === null) {
            return true;
        }
        try {
            return (bool) ($this->visibleWhen)($record);
        } catch (\Throwable $e) {
            Log::warning('Tab::isVisible closure threw', [
                'tab' => $this->label,
                'error' => $e->getMessage(),
            ]);

            return true;
        }
    }

    public function getComponents(): array
    {
        return $this->components;
    }

    public function toSchema(mixed $record = null): array
    {
        return [
            'type' => 'tab',
            'label' => $this->label,
            'icon' => $this->icon,
            'badge' => $this->badge,
            'columns' => $this->columns,
            'visibleWhen' => $this->isVisible($record),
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
