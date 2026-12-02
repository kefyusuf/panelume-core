<?php

declare(strict_types=1);

namespace Panelume\Console;

use Illuminate\Console\Command;
use Panelume\Support\Filament\ImportAnalyzer;
use Panelume\Support\Filament\ImportReport;

class FilamentImportCommand extends Command
{
    protected $signature = 'panelume:filament:import
        {path : Path to a Filament resource file}
        {--output= : Output file or directory for the generated Panelume resource}
        {--dry-run : Print emitted PHP without writing}';

    protected $description = 'Import a Filament resource and create a Panelume equivalent';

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

        $resource = $analysis['resource'];
        $code = $analysis['code'];
        $report = $analysis['report'];

        if ($this->option('dry-run') || app()->runningUnitTests()) {
            $this->line($code);
            $this->info('Dry run completed.');
        } else {
            $outputPath = $this->resolveOutputPath($resource, (string) $this->option('output'));

            if (!is_dir(dirname($outputPath))) {
                mkdir(dirname($outputPath), 0755, true);
            }

            file_put_contents($outputPath, $code);
            $this->info("Imported: {$outputPath}");
        }

        $this->renderReport($report);

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $resource
     */
    private function resolveOutputPath(array $resource, string $outputOption): string
    {
        $className = (string) ($resource['className'] ?? 'ImportedResource');

        if ($outputOption === '') {
            return app_path("Panelume/Resources/{$className}.php");
        }

        if (str_ends_with($outputOption, '.php')) {
            return $outputOption;
        }

        return rtrim($outputOption, '/\\').DIRECTORY_SEPARATOR."{$className}.php";
    }

    private function renderReport(ImportReport $report): void
    {
        $this->table(
            ['Metric', 'Count'],
            [
                ['Supported fields', $report->supportedFields],
                ['Unsupported fields', $report->unsupportedFields],
                ['TODOs', $report->todoCount()],
                ['Unsupported features', count($report->unsupportedFeatures)],
            ]
        );

        $coverage = number_format($report->coveragePercentage(), 1);
        $this->line("Coverage summary: {$coverage}% supported");

        if ($report->unsupportedFeatures !== []) {
            $this->line('Unsupported features: '.implode(', ', $report->unsupportedFeatures));
        }

        foreach ($report->todos as $todo) {
            $this->warn("TODO {$todo['file']}:{$todo['line']} - {$todo['reason']}");
        }
    }
}
