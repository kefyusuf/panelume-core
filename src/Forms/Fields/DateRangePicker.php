<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

class DateRangePicker extends Field
{
    private string $format = 'Y-m-d';

    private ?string $min = null;

    private ?string $max = null;

    private array $presets = [];

    public function format(string $format): static
    {
        $this->format = $format;

        return $this;
    }

    public function min(string $min): static
    {
        $this->min = $min;

        return $this;
    }

    public function max(string $max): static
    {
        $this->max = $max;

        return $this;
    }

    public function presets(array $presets): static
    {
        $this->presets = $presets;

        return $this;
    }

    protected function fieldType(): string
    {
        return 'daterange';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'format' => $this->format,
            'min' => $this->min,
            'max' => $this->max,
            'presets' => $this->presets,
        ];
    }
}
