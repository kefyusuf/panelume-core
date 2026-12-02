<?php

declare(strict_types=1);

namespace Panelume\Dashboard;

use Panelume\Models\DashboardLayout;

class DashboardLayoutService
{
    public function get(int $userId, string $panelId): ?DashboardLayout
    {
        return DashboardLayout::where('user_id', $userId)->where('panel_id', $panelId)->first();
    }

    public function save(int $userId, string $panelId, array $layout): DashboardLayout
    {
        return DashboardLayout::updateOrCreate(
            ['user_id' => $userId, 'panel_id' => $panelId],
            ['layout' => $layout]
        );
    }
}
