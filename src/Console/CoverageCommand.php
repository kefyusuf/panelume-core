<?php

declare(strict_types=1);

namespace Panelume\Console;

use Illuminate\Console\Command;
use Panelume\Support\Filament\ImportAnalyzer;
use Panelume\Support\Filament\ImportReport;

class CoverageCommand extends Command
{
    protected $signature = 'panelume:coverage
        {path : Path to a Filament resource file to analyze}';

    protected $description = 'Estimate migration feasibility from Filament to Panelume';

    public function handle(): int
    {
        $path = (string) $this->argument('path');

        if (!file_exists($path)) {
            $this->error("File not found: {$path}");

            return self::FAILURE;
        }

        $analysis = (new ImportAnalyzer)->analyze($path);
        $parsed = $analysis['parsed'];

        foreach ($parsed['errors'] as $error) {
            $this->warn("Parse warning: {$error}");
        }

        if ($parsed['ast'] === []) {
            $this->error("Unable to parse resource file: {$path}");

            return self::FAILURE;
        }

        $report = $analysis['report'];
        $percentage = (int) round($report->coveragePercentage());
        $issues = $this->buildIssues($report);
        $totalLines = substr_count($parsed['source'], "\n") + 1;

        $this->info('=== Migration Coverage Report ===');
        $this->line("File: {$path}");
        $this->line("Lines: {$totalLines}");
        $this->line('');

        if ($issues === []) {
            $this->info("Estimated automated migration: ~{$percentage}%");
            $this->info('No blockers found — likely fully automatable.');

            return self::SUCCESS;
        }

        $this->warn("Estimated automated migration: ~{$percentage}%");
        $this->line('');

        foreach ($issues as $issue) {
            $tag = $issue['severity'] === 'high' ? 'BLOCKER' : 'WARNING';
            $this->line("[{$tag}] {$issue['detail']}");
        }

        return self::SUCCESS;
    }

    /**
     * @return list<array{detail: string, severity: string}>
     */
    private function buildIssues(ImportReport $report): array
    {
        $issues = [];

        if ($report->todoCount() > 0) {
            $issues[] = [
                'detail' => 'Contains closures that cannot be automatically migrated',
                'severity' => 'high',
            ];
        }

        if (in_array('livewire emit/dispatch', $report->unsupportedFeatures, true)) {
            $issues[] = [
                'detail' => 'Contains Livewire events that need manual migration',
                'severity' => 'high',
            ];
        }

        if (
            in_array('relationManagers', $report->unsupportedFeatures, true)
            || in_array('getPages', $report->unsupportedFeatures, true)
        ) {
            $issues[] = [
                'detail' => 'Uses features (pages, relation managers) not yet available in Panelume',
                'severity' => 'medium',
            ];
        }

        return $issues;
    }
}
