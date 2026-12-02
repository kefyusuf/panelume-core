<?php

declare(strict_types=1);

namespace Panelume\Support;

use Panelume\Dashboard\DashboardManager;
use Panelume\Dashboard\Widgets\RecentRecordsWidget;
use Panelume\Dashboard\Widgets\StatWidget;
use Panelume\Forms\Fields\DateRangePicker;
use Panelume\Forms\Form;
use Panelume\Resources\ResourceRegistry;

class DefaultWidgetRegistrar
{
    public function __construct(
        private DashboardManager $manager,
        private ResourceRegistry $registry
    ) {}

    public function register(): void
    {
        // Phase 14 — default shared date-range filters for ops dashboards.
        $this->manager->filters()->formUsing(
            fn (Form $form) => $form->schema([
                DateRangePicker::make('start')->label('From'),
                DateRangePicker::make('end')->label('To'),
            ])
        );

        foreach ($this->registry->all() as $resource) {
            if (!$resource->showOnDashboard()) {
                continue;
            }

            $modelClass = $resource->model();
            $slug = $resource->slug();

            // Phase 14 — filter-aware totals (honors dashboard date range).
            $this->manager->register(
                (new StatWidget(
                    "total_{$slug}",
                    'Total '.ucfirst($slug),
                    function (array $filters) use ($modelClass): int {
                        $query = $modelClass::query();
                        $start = $filters['start'] ?? null;
                        $end = $filters['end'] ?? null;
                        if (is_string($start) && $start !== '') {
                            $query->whereDate('created_at', '>=', $start);
                        }
                        if (is_string($end) && $end !== '') {
                            $query->whereDate('created_at', '<=', $end);
                        }

                        return $query->count();
                    }
                ))->dateColumn('created_at')
            );

            $this->manager->register(
                (new RecentRecordsWidget(
                    "recent_{$slug}",
                    'Recent '.ucfirst($slug),
                    $modelClass,
                    'name'
                ))->dateColumn('created_at')
            );
        }
    }
}
