<?php

declare(strict_types=1);

namespace Panelume\Tables\Filters;

use Illuminate\Database\Eloquent\Builder;

class SelectFilter extends Filter
{
    private array $options = [];

    private bool $multiple = false;

    private ?string $placeholder = null;

    private bool $searchable = false;

    public function options(array $options): static
    {
        $this->options = $options;

        return $this;
    }

    public function multiple(bool $multiple = true): static
    {
        $this->multiple = $multiple;

        return $this;
    }

    public function placeholder(string $placeholder): static
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    public function searchable(bool $searchable = true): static
    {
        $this->searchable = $searchable;

        return $this;
    }

    protected function type(): string
    {
        return 'select';
    }

    public function toSchema(): array
    {
        return [
            ...$this->baseSchema(),
            'options' => $this->options,
            'multiple' => $this->multiple,
            'placeholder' => $this->placeholder,
            'searchable' => $this->searchable,
        ];
    }

    public function apply(Builder $query, mixed $value): Builder
    {
        return $this->applyOperator($query, $value);
    }
}
