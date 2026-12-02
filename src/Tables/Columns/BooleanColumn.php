<?php

declare(strict_types=1);

namespace Panelume\Tables\Columns;

class BooleanColumn extends Column
{
    private mixed $trueValue = true;

    private mixed $falseValue = false;

    private ?string $trueIcon = null;

    private ?string $falseIcon = null;

    private array $colors = [];

    private bool $switch = false;

    /** Inline toggle write (D3). Distinct from Column::toggleable() (column visibility). */
    private bool $toggle = false;

    public function trueValue(mixed $value): static
    {
        $this->trueValue = $value;

        return $this;
    }

    public function falseValue(mixed $value): static
    {
        $this->falseValue = $value;

        return $this;
    }

    public function trueIcon(?string $icon): static
    {
        $this->trueIcon = $icon;

        return $this;
    }

    public function falseIcon(?string $icon): static
    {
        $this->falseIcon = $icon;

        return $this;
    }

    public function colors(array $colors): static
    {
        $this->colors = $colors;

        return $this;
    }

    public function switch(bool $switch = true): static
    {
        $this->switch = $switch;

        return $this;
    }

    public function toggle(bool $toggle = true): static
    {
        $this->toggle = $toggle;
        $this->switch = true;

        return $this;
    }

    protected function type(): string
    {
        return 'boolean';
    }

    public function toSchema(): array
    {
        $schema = [
            ...parent::toSchema(),
            'trueValue' => $this->trueValue,
            'falseValue' => $this->falseValue,
            'trueIcon' => $this->trueIcon,
            'falseIcon' => $this->falseIcon,
            'colors' => $this->colors,
            'switch' => $this->switch,
        ];

        if ($this->toggle) {
            $schema['toggle'] = true;
        }

        return $schema;
    }
}
