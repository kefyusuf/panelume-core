<?php

declare(strict_types=1);

namespace Panelume\Forms\Wizard;

use Panelume\Forms\Form;

class Step extends Form
{
    private string $label;

    private ?string $icon = null;

    private ?string $description = null;

    final public function __construct(string $label = '')
    {
        $this->label = $label;
    }

    public static function make(string $label = ''): static
    {
        return new static($label);
    }

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function icon(string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function description(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function columns(int $columns): static
    {
        return parent::columns($columns);
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getIcon(): ?string
    {
        return $this->icon;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function toSchema(): array
    {
        return [
            'label' => $this->label,
            'icon' => $this->icon,
            'description' => $this->description,
            'columns' => $this->columns,
            'fields' => $this->normalizeComponents(),
        ];
    }
}
