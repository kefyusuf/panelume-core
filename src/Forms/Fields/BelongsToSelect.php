<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

use Panelume\Support\PanelPath;

class BelongsToSelect extends Field
{
    private string $relationName = '';

    private string $relatedModel = '';

    private string $displayAttribute = '';

    public function relation(string $name): static
    {
        $this->relationName = $name;

        return $this;
    }

    public function model(string $model): static
    {
        $this->relatedModel = $model;

        return $this;
    }

    public function displayAttribute(string $attribute): static
    {
        $this->displayAttribute = $attribute;

        return $this;
    }

    protected function fieldType(): string
    {
        return 'belongs_to_select';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'relation' => $this->relationName,
            'relatedModel' => $this->relatedModel,
            'displayAttribute' => $this->displayAttribute,
            'asyncSearchUrl' => PanelPath::url("api/related/{$this->relationName}"),
        ];
    }
}
