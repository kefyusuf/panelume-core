<?php

declare(strict_types=1);

namespace Panelume\Tables\Columns;

class IconColumn extends Column
{
    private array $icons = [];

    private ?string $defaultIcon = null;

    private ?string $size = null;

    public function icons(array $icons): static
    {
        $this->icons = $icons;

        return $this;
    }

    public function defaultIcon(?string $defaultIcon): static
    {
        $this->defaultIcon = $defaultIcon;

        return $this;
    }

    public function size(?string $size): static
    {
        $this->size = $size;

        return $this;
    }

    protected function type(): string
    {
        return 'icon';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'icons' => $this->icons,
            'defaultIcon' => $this->defaultIcon,
            'size' => $this->size,
        ];
    }
}
