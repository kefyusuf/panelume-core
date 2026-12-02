<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

class CurrencyInput extends Field
{
    private string $currency = 'USD';

    private ?string $locale = null;

    private ?float $min = null;

    private ?float $max = null;

    private float $step = 0.01;

    public function currency(string $currency): static
    {
        $this->currency = $currency;

        return $this;
    }

    public function locale(string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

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
        return 'currency';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'currency' => $this->currency,
            'locale' => $this->locale,
            'min' => $this->min,
            'max' => $this->max,
            'step' => $this->step,
        ];
    }
}
