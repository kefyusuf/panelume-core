<?php

declare(strict_types=1);

namespace Panelume\Plugins;

class ExportCsvPlugin extends BasePlugin
{
    public function name(): string
    {
        return 'export-csv';
    }

    public function version(): string
    {
        return '1.0.0';
    }

    public function description(): string
    {
        return 'CSV export support for table data.';
    }
}
