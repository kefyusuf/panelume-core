<?php

declare(strict_types=1);

namespace Panelume\Dashboard;

/**
 * Phase 14 — optional contract for widgets that consume dashboard filters.
 */
interface AcceptsDashboardFilters
{
    /**
     * @param  array<string, mixed>  $filters  raw dashboard filter values
     */
    public function renderWithFilters(array $filters): array;
}
