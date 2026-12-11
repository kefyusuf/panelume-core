<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

class TimeInput extends Field
{
    private string $format = 'H:i';

    public function format(string $format): static
    {
        $this->format = $format;

        return $this;
    }

    protected function fieldType(): string
    {
        return 'time';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'format' => $this->format,
        ];
    }
}
