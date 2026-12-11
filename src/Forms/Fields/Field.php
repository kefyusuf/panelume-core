<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

use Panelume\Forms\FormCondition;

abstract class Field
{
    protected string $name;

    protected string $label;

    protected bool $required = false;

    protected bool $disabled = false;

    protected bool $readonly = false;

    protected ?array $visibleIf = null;

    protected ?array $disabledIf = null;

    protected ?array $requiredIf = null;

    protected ?string $hint = null;

    protected ?string $placeholder = null;

    protected mixed $default = null;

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

    public function required(bool $required = true): static
    {
        $this->required = $required;

        return $this;
    }

    public function disabled(bool $disabled = true): static
    {
        $this->disabled = $disabled;

        return $this;
    }

    public function readonly(bool $readonly = true): static
    {
        $this->readonly = $readonly;

        return $this;
    }

    public function visibleIf(string|FormCondition $field, string $operator = '=', mixed $value = null): static
    {
        $this->visibleIf = ($field instanceof FormCondition ? $field : FormCondition::where($field, $operator, $value))->toSchema();

        return $this;
    }

    public function disabledIf(FormCondition $condition): static
    {
        $this->disabledIf = $condition->toSchema();

        return $this;
    }

    public function requiredIf(FormCondition $condition): static
    {
        $this->requiredIf = $condition->toSchema();

        return $this;
    }

    public function hint(?string $hint): static
    {
        $this->hint = $hint;

        return $this;
    }

    public function placeholder(?string $placeholder): static
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    public function default(mixed $default): static
    {
        $this->default = $default;

        return $this;
    }

    abstract protected function fieldType(): string;

    public function toSchema(): array
    {
        $schema = [
            'name' => $this->name,
            'type' => $this->fieldType(),
            'label' => $this->label,
            'required' => $this->required,
            'disabled' => $this->disabled,
            'readonly' => $this->readonly,
        ];

        if ($this->visibleIf) {
            $schema['visibleIf'] = $this->visibleIf;
        }
        if ($this->disabledIf) {
            $schema['disabledIf'] = $this->disabledIf;
        }
        if ($this->requiredIf) {
            $schema['requiredIf'] = $this->requiredIf;
        }
        if ($this->hint !== null) {
            $schema['hint'] = $this->hint;
        }
        if ($this->placeholder !== null) {
            $schema['placeholder'] = $this->placeholder;
        }
        if ($this->default !== null) {
            $schema['default'] = $this->default;
        }

        return $schema;
    }
}
