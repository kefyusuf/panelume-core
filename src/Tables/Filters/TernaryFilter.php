<?php

declare(strict_types=1);

namespace Panelume\Tables\Filters;

use Illuminate\Database\Eloquent\Builder;

class TernaryFilter extends Filter
{
    private ?string $trueLabel = null;

    private ?string $falseLabel = null;

    private ?string $allLabel = null;

    public function trueLabel(string $label): static
    {
        $this->trueLabel = $label;

        return $this;
    }

    public function falseLabel(string $label): static
    {
        $this->falseLabel = $label;

        return $this;
    }

    public function allLabel(string $label): static
    {
        $this->allLabel = $label;

        return $this;
    }

    protected function type(): string
    {
        return 'ternary';
    }

    public function toSchema(): array
    {
        return [
            ...$this->baseSchema(),
            'trueLabel' => $this->trueLabel,
            'falseLabel' => $this->falseLabel,
            'allLabel' => $this->allLabel,
        ];
    }

    public function apply(Builder $query, mixed $value): Builder
    {
        if ($value === 'all') {
            return $query;
        }

        $normalized = filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);

        return $query->where($this->name, $this->operator, $normalized ?? $value);
    }
}
