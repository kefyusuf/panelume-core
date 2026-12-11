<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

class TextareaInput extends Field
{
    private int $rows = 3;

    public function rows(int $rows): static
    {
        $this->rows = $rows;

        return $this;
    }

    protected function fieldType(): string
    {
        return 'textarea';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'rows' => $this->rows,
        ];
    }
}
