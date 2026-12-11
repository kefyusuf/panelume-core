<?php

declare(strict_types=1);

namespace Panelume\Infolists\Entries;

class ColorEntry extends Entry
{
    private ?string $defaultColor = null;

    private bool $showLabel = true;

    public function defaultColor(?string $color): static
    {
        $this->defaultColor = $color;

        return $this;
    }

    public function showLabel(bool $show = true): static
    {
        $this->showLabel = $show;

        return $this;
    }

    protected function type(): string
    {
        return 'color';
    }

    public function toSchema(): array
    {
        $schema = parent::toSchema();
        if (empty($schema)) {
            return $schema;
        }

        $schema['defaultColor'] = $this->defaultColor;
        $schema['showLabel'] = $this->showLabel;

        return $schema;
    }
}
