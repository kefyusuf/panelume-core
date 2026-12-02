<?php

declare(strict_types=1);

namespace Panelume\Tables\Filters;

use Illuminate\Database\Eloquent\Builder;

class DateRangeFilter extends Filter
{
    private ?string $fromLabel = null;

    private ?string $toLabel = null;

    public function fromLabel(string $label): static
    {
        $this->fromLabel = $label;

        return $this;
    }

    public function toLabel(string $label): static
    {
        $this->toLabel = $label;

        return $this;
    }

    protected function type(): string
    {
        return 'date_range';
    }

    public function toSchema(): array
    {
        return [
            ...$this->baseSchema(),
            'fromLabel' => $this->fromLabel,
            'toLabel' => $this->toLabel,
        ];
    }

    public function apply(Builder $query, mixed $value): Builder
    {
        if (!is_array($value)) {
            return $query;
        }

        $from = $value['from'] ?? null;
        $to = $value['to'] ?? null;

        if ($from) {
            $query->whereDate($this->name, '>=', $from);
        }

        if ($to) {
            $query->whereDate($this->name, '<=', $to);
        }

        return $query;
    }
}
