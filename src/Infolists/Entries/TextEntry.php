<?php

declare(strict_types=1);

namespace Panelume\Infolists\Entries;

class TextEntry extends Entry
{
    private bool $badge = false;

    private bool $copyable = false;

    private bool $numeric = false;

    private ?string $dateFormat = null;

    private ?string $prefix = null;

    private ?string $suffix = null;

    private mixed $colorMap = null;

    private ?string $placeholder = null;

    public function badge(bool $badge = true): static
    {
        $this->badge = $badge;

        return $this;
    }

    public function copyable(bool $copyable = true): static
    {
        $this->copyable = $copyable;

        return $this;
    }

    public function placeholder(string $placeholder): static
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    public function numeric(bool $numeric = true): static
    {
        $this->numeric = $numeric;

        return $this;
    }

    public function dateTime(?string $format = null): static
    {
        $this->dateFormat = $format ?? 'Y-m-d H:i:s';

        return $this;
    }

    public function prefix(string $prefix): static
    {
        $this->prefix = $prefix;

        return $this;
    }

    public function suffix(string $suffix): static
    {
        $this->suffix = $suffix;

        return $this;
    }

    /**
     * @param  array|callable  $colors  Map of value => color, or callable
     */
    public function color(mixed $colors): static
    {
        $this->colorMap = $colors;

        return $this;
    }

    protected function type(): string
    {
        return 'text';
    }

    public function toSchema(): array
    {
        $schema = parent::toSchema();
        if (empty($schema)) {
            return $schema;
        }

        $schema['badge'] = $this->badge;
        $schema['copyable'] = $this->copyable;
        $schema['numeric'] = $this->numeric;
        $schema['prefix'] = $this->prefix;
        $schema['suffix'] = $this->suffix;
        $schema['placeholder'] = $this->placeholder;

        if ($this->dateFormat) {
            $schema['dateFormat'] = $this->dateFormat;
            $schema['type'] = 'date';
        }

        if ($this->colorMap && is_array($this->colorMap)) {
            $schema['colors'] = $this->colorMap;
        }

        return $schema;
    }
}
