<?php

declare(strict_types=1);

namespace Panelume\Infolists\Entries;

class BooleanEntry extends Entry
{
    private mixed $trueValue = true;

    private mixed $falseValue = false;

    private ?string $trueIcon = null;

    private ?string $falseIcon = null;

    private array $colors = [];

    private bool $switch = false;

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

    protected function type(): string
    {
        return 'boolean';
    }

    public function toSchema(): array
    {
        $schema = parent::toSchema();
        if (empty($schema)) {
            return $schema;
        }

        $schema['trueValue'] = $this->trueValue;
        $schema['falseValue'] = $this->falseValue;
        $schema['trueIcon'] = $this->trueIcon;
        $schema['falseIcon'] = $this->falseIcon;
        $schema['colors'] = $this->colors;
        $schema['switch'] = $this->switch;

        return $schema;
    }
}
