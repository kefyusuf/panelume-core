<?php

declare(strict_types=1);

namespace Panelume\Dashboard\Widgets;

use Panelume\Dashboard\AcceptsDashboardFilters;
use Panelume\Dashboard\AppliesDashboardDateFilter;
use Panelume\Dashboard\Widget;

class StatWidget extends Widget implements AcceptsDashboardFilters
{
    use AppliesDashboardDateFilter;

    private \Closure $valueCallback;

    private ?string $icon = null;

    private ?string $trend = null;

    /**
     * When true, valueCallback receives the dashboard filters array.
     */
    private bool $acceptsFilters = false;

    public function __construct(string $id, string $label, callable $valueCallback)
    {
        parent::__construct($id, $label);
        $this->valueCallback = $valueCallback instanceof \Closure ? $valueCallback : \Closure::fromCallable($valueCallback);
        $this->width = 1;
    }

    /**
     * Value callback signature becomes fn (array $filters): mixed.
     */
    public function filterAware(bool $aware = true): self
    {
        $this->acceptsFilters = $aware;

        return $this;
    }

    public function icon(string $icon): self
    {
        $this->icon = $icon;

        return $this;
    }

    public function trend(?string $trend): self
    {
        $this->trend = $trend;

        return $this;
    }

    public function render(): array
    {
        return $this->renderWithFilters([]);
    }

    public function renderWithFilters(array $filters): array
    {
        $value = $this->acceptsFilters
            ? ($this->valueCallback)($filters)
            : $this->resolveBuiltinValue($filters);

        return [
            'type' => 'stat',
            'id' => $this->id,
            'label' => $this->label,
            'value' => $value,
            'icon' => $this->icon,
            'trend' => $this->trend,
            'width' => $this->width,
            'height' => $this->height,
        ];
    }

    /**
     * Default widgets registered with a zero-arg callback stay filter-blind.
     * Callbacks that declare a parameter (or set filterAware) get filters.
     */
    private function resolveBuiltinValue(array $filters): mixed
    {
        $reflection = new \ReflectionFunction($this->valueCallback);

        if ($reflection->getNumberOfParameters() > 0) {
            return ($this->valueCallback)($filters);
        }

        return ($this->valueCallback)();
    }
}
