<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

class Slider extends Field
{
    private float $min = 0;

    private float $max = 100;

    private float $step = 1;

    private bool $showValue = true;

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

    public function showValue(bool $show = true): static
    {
        $this->showValue = $show;

        return $this;
    }

    protected function fieldType(): string
    {
        return 'slider';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'min' => $this->min,
            'max' => $this->max,
            'step' => $this->step,
            'showValue' => $this->showValue,
        ];
    }
}
