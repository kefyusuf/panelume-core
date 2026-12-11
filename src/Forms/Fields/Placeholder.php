<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

class Placeholder extends Field
{
    private string $content = '';

    private string $variant = 'info';

    public function content(string $content): static
    {
        $this->content = $content;

        return $this;
    }

    public function variant(string $variant): static
    {
        $allowed = ['info', 'warning', 'success', 'danger'];
        if (in_array($variant, $allowed, true)) {
            $this->variant = $variant;
        }

        return $this;
    }

    protected function fieldType(): string
    {
        return 'placeholder';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'content' => $this->content,
            'variant' => $this->variant,
        ];
    }
}
