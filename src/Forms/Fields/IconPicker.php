<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

class IconPicker extends Field
{
    private string $set = '';

    private bool $searchable = true;

    public function set(string $set): static
    {
        $this->set = $set;

        return $this;
    }

    public function searchable(bool $searchable = true): static
    {
        $this->searchable = $searchable;

        return $this;
    }

    protected function fieldType(): string
    {
        return 'icon';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'set' => $this->set,
            'searchable' => $this->searchable,
        ];
    }
}
