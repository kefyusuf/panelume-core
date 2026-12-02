<?php

declare(strict_types=1);

namespace Panelume\Tables\Columns;

class TextColumn extends Column
{
    private bool $editable = false;

    private array $selectableOptions = [];

    private ?string $placeholder = null;

    private bool $copyable = false;

    private ?int $limit = null;

    public function editable(bool $editable = true): static
    {
        $this->editable = $editable;

        return $this;
    }

    public function selectable(array $options): static
    {
        $this->selectableOptions = $options;
        $this->editable = true;

        return $this;
    }

    public function placeholder(?string $placeholder): static
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    public function copyable(bool $copyable = true): static
    {
        $this->copyable = $copyable;

        return $this;
    }

    public function limit(?int $limit): static
    {
        $this->limit = $limit;

        return $this;
    }

    protected function type(): string
    {
        return 'text';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'editable' => $this->editable,
            'selectable' => !empty($this->selectableOptions) ? $this->selectableOptions : null,
            'selectOptions' => !empty($this->selectableOptions) ? $this->selectableOptions : null,
            'placeholder' => $this->placeholder,
            'copyable' => $this->copyable,
            'limit' => $this->limit,
        ];
    }
}
