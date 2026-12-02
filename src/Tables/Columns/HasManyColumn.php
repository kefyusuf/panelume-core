<?php

declare(strict_types=1);

namespace Panelume\Tables\Columns;

class HasManyColumn extends Column
{
    private string $relationName = '';

    private ?string $displayAttribute = null;

    private ?string $aggregate = null;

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

    public function aggregate(string $aggregate): static
    {
        $this->aggregate = $aggregate;

        return $this;
    }

    protected function type(): string
    {
        return 'has_many';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'relation' => $this->relationName,
            'displayAttribute' => $this->displayAttribute ?? "{$this->relationName}_count",
            'aggregate' => $this->aggregate,
        ];
    }
}
