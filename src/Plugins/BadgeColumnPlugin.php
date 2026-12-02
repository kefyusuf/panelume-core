<?php

declare(strict_types=1);

namespace Panelume\Plugins;

class BadgeColumnPlugin extends BasePlugin
{
    public function name(): string
    {
        return 'badge-column';
    }

    public function version(): string
    {
        return '1.0.0';
    }

    public function description(): string
    {
        return 'Adds BadgeColumn type for table columns with color-coded badges.';
    }
}
