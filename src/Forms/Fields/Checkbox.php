<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

class Checkbox extends Field
{
    private bool $inline = false;

    public function inline(bool $inline = true): static
    {
        $this->inline = $inline;

        return $this;
    }

    protected function fieldType(): string
    {
        return 'checkbox';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'inline' => $this->inline,
        ];
    }
}
