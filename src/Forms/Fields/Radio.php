<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

class Radio extends Field
{
    private array $options = [];

    private bool $inline = false;

    public function options(array $options): static
    {
        $this->options = $options;

        return $this;
    }

    public function inline(bool $inline = true): static
    {
        $this->inline = $inline;

        return $this;
    }

    protected function fieldType(): string
    {
        return 'radio';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'options' => $this->options,
            'inline' => $this->inline,
        ];
    }
}
