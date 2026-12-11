<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

class Repeater extends Field
{
    /** @var Field[] */
    private array $subFields = [];

    private int $minItems = 0;

    private int $maxItems = 0;

    private string $addLabel = 'Add Item';

    private ?int $defaultItems = null;

    /**
     * @param  Field[]  $fields
     */
    public function schema(array $fields): static
    {
        $this->subFields = $fields;

        return $this;
    }

    public function minItems(int $min): static
    {
        $this->minItems = $min;

        return $this;
    }

    public function maxItems(int $max): static
    {
        $this->maxItems = $max;

        return $this;
    }

    public function addLabel(string $label): static
    {
        $this->addLabel = $label;

        return $this;
    }

    public function defaultItems(int $count): static
    {
        $this->defaultItems = $count;

        return $this;
    }

    protected function fieldType(): string
    {
        return 'repeater';
    }

    public function toSchema(): array
    {
        $subSchemas = array_map(
            fn (Field $field) => $field->toSchema(),
            $this->subFields
        );

        return [
            ...parent::toSchema(),
            'subFields' => $subSchemas,
            'minItems' => $this->minItems,
            'maxItems' => $this->maxItems,
            'addLabel' => $this->addLabel,
            'defaultItems' => $this->defaultItems,
        ];
    }

    /**
     * Compile nested validation rules for repeater sub-fields.
     *
     * @return array<string, string[]> Rule name => array of rule strings
     */
    public function compileValidationRules(): array
    {
        $rules = [];

        $rules[$this->name] = ['array'];
        if ($this->minItems > 0) {
            $rules[$this->name][] = "min:{$this->minItems}";
        }
        if ($this->maxItems > 0) {
            $rules[$this->name][] = "max:{$this->maxItems}";
        }

        foreach ($this->subFields as $subField) {
            $prefix = "{$this->name}.*.{$subField->name}";
            $subRules = [];

            if ($subField->required) {
                $subRules[] = 'required';
            }

            $type = $subField->fieldType();
            if (in_array($type, ['email'], true)) {
                $subRules[] = 'email';
            }
            if (in_array($type, ['number', 'currency'], true)) {
                $subRules[] = 'numeric';
            }

            if (count($subRules) > 0) {
                $rules[$prefix] = $subRules;
            }
        }

        return $rules;
    }
}
