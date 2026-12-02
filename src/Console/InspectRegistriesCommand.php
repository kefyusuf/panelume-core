<?php

declare(strict_types=1);

namespace Panelume\Console;

use Illuminate\Console\Command;
use Panelume\Registries\ActionRegistry;
use Panelume\Registries\ColumnRegistry;
use Panelume\Registries\FieldRegistry;
use Panelume\Registries\FilterRegistry;

class InspectRegistriesCommand extends Command
{
    protected $signature = 'panelume:registry:list';

    protected $description = 'List all registered Field, Column, Filter, and Action types';

    public function handle(
        FieldRegistry $fields,
        ColumnRegistry $columns,
        FilterRegistry $filters,
        ActionRegistry $actions,
    ): int {
        $this->renderTable('Fields', $fields->all());
        $this->newLine();
        $this->renderTable('Columns', $columns->all());
        $this->newLine();
        $this->renderTable('Filters', $filters->all());
        $this->newLine();
        $this->renderTable('Actions', $actions->all());

        return self::SUCCESS;
    }

    /**
     * @param  array<string, class-string>  $types
     */
    private function renderTable(string $label, array $types): void
    {
        $this->line("<info>{$label}</info>");

        if (empty($types)) {
            $this->line('  (none registered)');

            return;
        }

        $rows = [];
        foreach ($types as $type => $class) {
            $rows[] = [$type, $class];
        }

        $this->table(['Type', 'Class'], $rows);
    }
}
