<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

class TextInput extends Field
{
    private bool $isEmail = false;

    public function email(bool $email = true): static
    {
        $this->isEmail = $email;

        return $this;
    }

    protected function fieldType(): string
    {
        return $this->isEmail ? 'email' : 'text';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'email' => $this->isEmail,
        ];
    }
}
