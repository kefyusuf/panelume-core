<?php

declare(strict_types=1);

namespace Panelume\Tables\Columns;

use Panelume\Tables\Summarizers\Summarizer;

abstract class Column
{
    protected string $name;

    protected string $label;

    protected bool $sortable = false;

    protected bool $searchable = false;

    protected bool $visible = true;

    protected bool $badge = false;

    protected array $meta = [];

    protected array $litMeta = [];

    protected bool $toggleable = false;

    protected bool $hiddenByDefault = false;

    protected bool $filterable = false;

    protected ?string $alignment = null;

    protected ?int $width = null;

    protected bool $sticky = false;

    /** @var list<Summarizer> */
    protected array $summaries = [];

    protected ?string $columnGroup = null;

    final public function __construct(string $name)
    {
        $this->name = $name;
        $this->label = $name;
    }

    public static function make(string $name): static
    {
        return new static($name);
    }

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function sortable(bool $sortable = true): static
    {
        $this->sortable = $sortable;

        return $this;
    }

    public function searchable(bool $searchable = true): static
    {
        $this->searchable = $searchable;

        return $this;
    }

    public function visible(bool $visible = true): static
    {
        $this->visible = $visible;

        return $this;
    }

    public function badge(bool $badge = true): static
    {
        $this->badge = $badge;

        return $this;
    }

    public function toggleable(bool $toggleable = true, bool $hiddenByDefault = false): static
    {
        $this->toggleable = $toggleable;
        $this->litMeta['toggleable'] = $toggleable;
        $this->litMeta['toggledHiddenByDefault'] = $hiddenByDefault;
        $this->hiddenByDefault = $hiddenByDefault;

        return $this;
    }

    public function filterable(bool $filterable = true): static
    {
        $this->filterable = $filterable;
        $this->litMeta['filterable'] = $filterable;

        return $this;
    }

    public function alignment(?string $alignment): static
    {
        if ($alignment !== null && !in_array($alignment, ['left', 'center', 'right'], true)) {
            throw new \InvalidArgumentException("Invalid alignment: $alignment");
        }
        $this->alignment = $alignment;

        return $this;
    }

    public function width(?int $width): static
    {
        $this->width = $width;

        return $this;
    }

    /** Sticky left column during horizontal scroll (C1). */
    public function sticky(bool $sticky = true): static
    {
        $this->sticky = $sticky;

        return $this;
    }

    /** Footer summaries computed server-side (Phase 10). */
    public function summarize(Summarizer ...$summarizers): static
    {
        $this->summaries = array_values($summarizers);

        return $this;
    }

    /** @return list<Summarizer> */
    public function getSummarizers(): array
    {
        return $this->summaries;
    }

    /** Header group label spanning consecutive sibling columns (Phase 10). */
    public function columnGroup(?string $group): static
    {
        $this->columnGroup = $group;

        return $this;
    }

    public function getColumnGroup(): ?string
    {
        return $this->columnGroup;
    }

    public function getName(): string
    {
        return $this->name;
    }

    abstract protected function type(): string;

    public function toSchema(): array
    {
        $schema = [
            'name' => $this->name,
            'type' => $this->type(),
            'label' => $this->label,
            'sortable' => $this->sortable,
            'searchable' => $this->searchable,
            'visible' => $this->visible,
            'badge' => $this->badge,
            'toggleable' => $this->toggleable,
            'hiddenByDefault' => $this->hiddenByDefault,
            'filterable' => $this->filterable,
            'meta' => $this->meta,
            'litMeta' => $this->litMeta,
            'alignment' => $this->alignment,
            'width' => $this->width,
        ];

        // Additive only when enabled so v1 fixtures stay stable (D-B).
        if ($this->sticky) {
            $schema['sticky'] = true;
        }

        if (! empty($this->summaries)) {
            $schema['summaries'] = array_map(
                fn (Summarizer $summarizer) => $summarizer->toSchema(),
                $this->summaries,
            );
        }

        if ($this->columnGroup !== null) {
            $schema['columnGroup'] = $this->columnGroup;
        }

        return $schema;
    }
}
