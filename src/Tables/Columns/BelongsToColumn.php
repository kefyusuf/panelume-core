<?php

declare(strict_types=1);

namespace Panelume\Tables\Columns;

class BelongsToColumn extends Column
{
    private string $relationName = '';

    private string $displayAttribute = '';

    public function relation(string $name): static
    {
        $this->relationName = $name;

        return $this;
    }

    public function displayAttribute(string $attribute): static
    {
        $this->displayAttribute = $attribute;

        return $this;
    }

    public function relationName(): string
    {
        return $this->relationName;
    }

    protected function type(): string
    {
        return 'belongs_to';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'relation' => $this->relationName,
            'displayAttribute' => $this->displayAttribute,
        ];
    }
}
