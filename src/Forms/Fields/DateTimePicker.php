<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

class DateTimePicker extends Field
{
    private string $format = 'Y-m-d H:i:s';

    private bool $withoutTime = false;

    private ?string $min = null;

    private ?string $max = null;

    public function format(string $format): static
    {
        $this->format = $format;

        return $this;
    }

    public function withoutTime(bool $withoutTime = true): static
    {
        $this->withoutTime = $withoutTime;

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

    protected function fieldType(): string
    {
        return 'datetime';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'format' => $this->format,
            'withTime' => !$this->withoutTime,
            'min' => $this->min,
            'max' => $this->max,
        ];
    }
}
