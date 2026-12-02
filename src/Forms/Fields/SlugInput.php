<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

class SlugInput extends Field
{
    private string $source = '';

    public function source(string $fieldName): static
    {
        $this->source = $fieldName;

        return $this;
    }

    protected function fieldType(): string
    {
        return 'slug';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'source' => $this->source,
        ];
    }
}
