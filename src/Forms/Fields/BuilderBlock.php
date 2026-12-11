<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

class BuilderBlock
{
    private string $name;

    private string $label;

    private string $icon = '';

    private ?string $preview = null;

    /** @var Field[] */
    private array $subFields = [];

    public function __construct(string $name)
    {
        $this->name = $name;
        $this->label = $name;
    }

    public static function make(string $name): self
    {
        return new self($name);
    }

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    /**
     * @param  Field[]  $fields
     */
    public function schema(array $fields): static
    {
        $this->subFields = $fields;

        return $this;
    }

    public function icon(string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function preview(string $preview): static
    {
        $this->preview = $preview;

        return $this;
    }

    public function toSchema(): array
    {
        return [
            'name' => $this->name,
            'label' => $this->label,
            'icon' => $this->icon,
            'preview' => $this->preview,
            'subFields' => array_map(
                fn (Field $field) => $field->toSchema(),
                $this->subFields
            ),
        ];
    }
}
