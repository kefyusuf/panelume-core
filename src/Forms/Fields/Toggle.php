<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

class Toggle extends Field
{
    private string $onColor = 'green';

    private string $offColor = 'gray';

    private bool $inline = false;

    public function onColor(string $color): static
    {
        $this->onColor = $color;

        return $this;
    }

    public function offColor(string $color): static
    {
        $this->offColor = $color;

        return $this;
    }

    public function inline(bool $inline = true): static
    {
        $this->inline = $inline;

        return $this;
    }

    protected function fieldType(): string
    {
        return 'toggle';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'onColor' => $this->onColor,
            'offColor' => $this->offColor,
            'inline' => $this->inline,
        ];
    }
}
