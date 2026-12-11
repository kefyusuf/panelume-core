<?php

declare(strict_types=1);

namespace Panelume\Tables\Columns;

class CountColumn extends Column
{
    private string $relationName = '';

    private ?string $displayAttribute = null;

    public function relation(string $name): static
    {
        $this->relationName = $name;

        return $this;
    }

    public function relationName(): string
    {
        return $this->relationName;
    }

    public function displayAttribute(string $attribute): static
    {
        $this->displayAttribute = $attribute;

        return $this;
    }

    protected function type(): string
    {
        return 'count';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'relation' => $this->relationName,
            'displayAttribute' => $this->displayAttribute ?? "{$this->relationName}_count",
        ];
    }
}
