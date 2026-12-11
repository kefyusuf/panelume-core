<?php

declare(strict_types=1);

namespace Panelume\Tables\Columns;

class DateColumn extends Column
{
    private ?string $format = null;

    private ?string $timezone = null;

    private bool $diffForHumans = false;

    public function format(string $format): static
    {
        $this->format = $format;

        return $this;
    }

    public function timezone(string $timezone): static
    {
        $this->timezone = $timezone;

        return $this;
    }

    public function diffForHumans(bool $diffForHumans = true): static
    {
        $this->diffForHumans = $diffForHumans;

        return $this;
    }

    protected function type(): string
    {
        return 'date';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'format' => $this->format,
            'timezone' => $this->timezone,
            'diffForHumans' => $this->diffForHumans,
        ];
    }
}
