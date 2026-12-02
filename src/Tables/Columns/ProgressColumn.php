<?php

declare(strict_types=1);

namespace Panelume\Tables\Columns;

class ProgressColumn extends Column
{
    private int|float $max = 100;

    private ?string $color = null;

    private bool $showLabel = false;

    /** @var list<array{max: int|float, color: string}> */
    private array $thresholds = [];

    public function max(int|float $max): static
    {
        $this->max = $max;

        return $this;
    }

    public function color(?string $color): static
    {
        $this->color = $color;

        return $this;
    }

    public function showLabel(bool $showLabel = true): static
    {
        $this->showLabel = $showLabel;

        return $this;
    }

    /**
     * @param  list<array{max: int|float, color: string}>  $thresholds
     */
    public function thresholds(array $thresholds): static
    {
        $this->thresholds = $thresholds;

        return $this;
    }

    protected function type(): string
    {
        return 'progress';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'max' => $this->max,
            'color' => $this->color,
            'showLabel' => $this->showLabel,
            'thresholds' => $this->thresholds,
        ];
    }
}
