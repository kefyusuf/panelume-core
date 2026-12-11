<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

class RichEditor extends Field
{
    private array $toolbar = ['bold', 'italic', 'underline', 'heading', 'list', 'link', 'image'];

    private ?int $minHeight = null;

    private ?int $maxHeight = null;

    public function toolbar(array $tools): static
    {
        $this->toolbar = $tools;

        return $this;
    }

    public function minHeight(int $px): static
    {
        $this->minHeight = $px;

        return $this;
    }

    public function maxHeight(int $px): static
    {
        $this->maxHeight = $px;

        return $this;
    }

    protected function fieldType(): string
    {
        return 'rich_editor';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'toolbar' => $this->toolbar,
            'minHeight' => $this->minHeight,
            'maxHeight' => $this->maxHeight,
        ];
    }
}
