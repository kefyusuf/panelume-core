<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

class PasswordInput extends Field
{
    private bool $showToggle = true;

    public function showToggle(bool $show = true): static
    {
        $this->showToggle = $show;

        return $this;
    }

    protected function fieldType(): string
    {
        return 'password';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'showToggle' => $this->showToggle,
        ];
    }
}
