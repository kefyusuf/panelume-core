<?php

declare(strict_types=1);

namespace Panelume\Infolists\Entries;

abstract class Entry
{
    protected string $name;

    protected string $label;

    protected bool $visible = true;

    protected ?int $columnSpan = null;

    protected ?string $description = null;

    protected ?int $order = null;

    final public function __construct(string $name)
    {
        $this->name = $name;
        $this->label = $name;
    }

    public static function make(string $name): static
    {
        return new static($name);
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function visible(bool $visible = true): static
    {
        $this->visible = $visible;

        return $this;
    }

    public function columnSpan(int $span): static
    {
        $this->columnSpan = $span;

        return $this;
    }

    public function description(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function order(int $order): static
    {
        $this->order = $order;

        return $this;
    }

    public function getOrder(): ?int
    {
        return $this->order;
    }

    abstract protected function type(): string;

    public function toSchema(): array
    {
        if (!$this->visible) {
            return [];
        }

        $schema = [
            'name' => $this->name,
            'type' => $this->type(),
            'label' => $this->label,
        ];

        if ($this->columnSpan !== null) {
            $schema['columnSpan'] = $this->columnSpan;
        }
        if ($this->description !== null) {
            $schema['description'] = $this->description;
        }

        return $schema;
    }
}
