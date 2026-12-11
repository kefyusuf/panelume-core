<?php

declare(strict_types=1);

namespace Panelume\Dashboard\Widgets;

use Panelume\Dashboard\AcceptsDashboardFilters;
use Panelume\Dashboard\Widget;

class ChartWidget extends Widget implements AcceptsDashboardFilters
{
    /** @var list<string> */
    private array $chartTypes = ['bar', 'line', 'pie', 'doughnut'];

    private string $chartType = 'bar';

    /** @var list<string> */
    private array $labels = [];

    private array $datasets = [];

    /** @var (callable(array): array)|null */
    private $dataCallback = null;

    public function __construct(string $id, string $label)
    {
        parent::__construct($id, $label);
        $this->width = 2;
        $this->height = 2;
    }

    public function chartType(string $type): self
    {
        if (! in_array($type, $this->chartTypes, true)) {
            throw new \InvalidArgumentException("Chart type [{$type}] is not supported.");
        }

        $this->chartType = $type;

        // Pie/doughnut are single-dataset slice charts.
        if (in_array($type, ['pie', 'doughnut'], true)) {
            $this->width = 1;
            $this->height = 1;
        }

        return $this;
    }

    /** @param list<string> $labels */
    public function labels(array $labels): self
    {
        $this->labels = $labels;

        return $this;
    }

    public function addDataset(string $label, array $data, ?string $color = null): self
    {
        $dataset = ['label' => $label, 'data' => $data];
        if ($color !== null) {
            $dataset['color'] = $color;
        }
        $this->datasets[] = $dataset;

        return $this;
    }

    /** @param list<string> $colors per-slice colors for pie/doughnut */
    public function colors(array $colors): self
    {
        if ($this->datasets === []) {
            $this->datasets[] = ['label' => $this->label, 'data' => []];
        }
        $this->datasets[0]['colors'] = $colors;

        return $this;
    }

    /**
     * Dynamic data: fn (array $filters): array{labels: list<string>, datasets: list<array>}
     */
    public function dataUsing(callable $callback): self
    {
        $this->dataCallback = $callback instanceof \Closure ? $callback : \Closure::fromCallable($callback);

        return $this;
    }

    public function render(): array
    {
        return $this->renderWithFilters([]);
    }

    public function renderWithFilters(array $filters): array
    {
        $labels = $this->labels;
        $datasets = $this->datasets;

        if ($this->dataCallback !== null) {
            $resolved = ($this->dataCallback)($filters);
            $labels = $resolved['labels'] ?? $labels;
            $datasets = $resolved['datasets'] ?? $datasets;
        }

        return [
            'type' => 'chart',
            'id' => $this->id,
            'label' => $this->label,
            'width' => $this->width,
            'height' => $this->height,
            'chartType' => $this->chartType,
            'labels' => $labels,
            'datasets' => $datasets,
        ];
    }
}
