<?php

declare(strict_types=1);

namespace Panelume\Tables\Columns;

class BadgeColumn extends Column
{
    private array $colors = [];

    private ?string $defaultColor = null;

    private ?string $icon = null;

    private bool $pill = true;

    public function colors(array $colors): static
    {
        $this->colors = $colors;

        return $this;
    }

    public function defaultColor(?string $defaultColor): static
    {
        $this->defaultColor = $defaultColor;

        return $this;
    }

    public function icon(?string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function pill(bool $pill = true): static
    {
        $this->pill = $pill;

        return $this;
    }

    protected function type(): string
    {
        return 'badge';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'colors' => $this->colors,
            'defaultColor' => $this->defaultColor,
            'icon' => $this->icon,
            'pill' => $this->pill,
        ];
    }
}
