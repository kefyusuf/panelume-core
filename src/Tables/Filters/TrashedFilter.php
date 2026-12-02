<?php

declare(strict_types=1);

namespace Panelume\Tables\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class TrashedFilter extends Filter
{
    private ?string $activeLabel = null;

    private ?string $trashedLabel = null;

    private ?string $allLabel = null;

    public function activeLabel(string $label): static
    {
        $this->activeLabel = $label;

        return $this;
    }

    public function trashedLabel(string $label): static
    {
        $this->trashedLabel = $label;

        return $this;
    }

    public function allLabel(string $label): static
    {
        $this->allLabel = $label;

        return $this;
    }

    protected function type(): string
    {
        return 'trashed';
    }

    public function toSchema(): array
    {
        return [
            ...$this->baseSchema(),
            'activeLabel' => $this->activeLabel,
            'trashedLabel' => $this->trashedLabel,
            'allLabel' => $this->allLabel,
        ];
    }

    public function apply(Builder $query, mixed $value): Builder
    {
        $model = $query->getModel();

        if ($value === 'all') {
            $query->withoutGlobalScope(SoftDeletingScope::class);

            return $query;
        }

        if ($value === 'trashed' && method_exists($model, 'getQualifiedDeletedAtColumn')) {
            $query->withoutGlobalScope(SoftDeletingScope::class)
                ->whereNotNull($model->getQualifiedDeletedAtColumn());

            return $query;
        }

        return $query;
    }
}
