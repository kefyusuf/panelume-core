<?php

declare(strict_types=1);

namespace Panelume\Infolists\Entries;

class IconEntry extends Entry
{
    private bool $boolean = false;

    private ?string $iconTrue = null;

    private ?string $iconFalse = null;

    private mixed $iconMap = null;

    public function boolean(?string $trueIcon = null, ?string $falseIcon = null): static
    {
        $this->boolean = true;
        $this->iconTrue = $trueIcon ?? 'check-circle';
        $this->iconFalse = $falseIcon ?? 'x-circle';

        return $this;
    }

    /** @param  array|callable  $icons Map of value => icon name */
    public function icon(mixed $icons): static
    {
        $this->iconMap = $icons;

        return $this;
    }

    protected function type(): string
    {
        return 'icon';
    }

    public function toSchema(): array
    {
        $schema = parent::toSchema();
        if (empty($schema)) {
            return $schema;
        }

        $schema['boolean'] = $this->boolean;
        if ($this->boolean) {
            $schema['iconTrue'] = $this->iconTrue;
            $schema['iconFalse'] = $this->iconFalse;
        }
        if ($this->iconMap && is_array($this->iconMap)) {
            $schema['icons'] = $this->iconMap;
        }

        return $schema;
    }
}
