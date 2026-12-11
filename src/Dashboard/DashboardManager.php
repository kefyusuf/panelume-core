<?php

declare(strict_types=1);

namespace Panelume\Dashboard;

use Panelume\Notifications\SseEventBus;

class DashboardManager
{
    private array $widgets = [];

    private DashboardFilters $filters;

    public function __construct(?DashboardFilters $filters = null)
    {
        $this->filters = $filters ?? new DashboardFilters;
    }

    public function register(Widget $widget): void
    {
        $this->widgets[$widget->id()] = $widget;
    }

    public function all(): array
    {
        return $this->widgets;
    }

    public function filters(): DashboardFilters
    {
        return $this->filters;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function render(array $filters = []): array
    {
        return array_values(array_map(function (Widget $w) use ($filters) {
            $payload = $w instanceof AcceptsDashboardFilters
                ? $w->renderWithFilters($filters)
                : $w->render();

            return array_merge($payload, ['refresh_interval' => $w->refreshInterval()]);
        }, $this->widgets));
    }

    /** @return array<string, mixed> */
    public function renderPayload(array $filters = []): array
    {
        $payload = [
            'widgets' => $this->render($filters),
        ];

        if ($this->filters->hasSchema()) {
            $payload['filtersSchema'] = $this->filters->schema();
            $payload['filters'] = array_merge($this->filters->defaultValues(), $filters);
        }

        return $payload;
    }

    public function emitRefresh(int $userId, string $panelId, array $filters = []): void
    {
        $bus = app(SseEventBus::class);
        $bus->push($userId, 'dashboard.refresh', [
            'panel_id' => $panelId,
            'widgets' => $this->render($filters),
        ]);
    }
}
