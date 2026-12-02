<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

class NumberInput extends Field
{
    private ?float $min = null;

    private ?float $max = null;

    private ?float $step = null;

    public function min(float $min): static
    {
        $this->min = $min;

        return $this;
    }

    public function max(float $max): static
    {
        $this->max = $max;

        return $this;
    }

    public function step(float $step): static
    {
        $this->step = $step;

        return $this;
    }

    protected function fieldType(): string
    {
        return 'number';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'min' => $this->min,
            'max' => $this->max,
            'step' => $this->step,
        ];
    }
}
