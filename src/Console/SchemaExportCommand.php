<?php

declare(strict_types=1);

namespace Panelume\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Panelume\Resources\ResourceRegistry;
use Panelume\Schema\SchemaCompiler;

/**
 * Emits table schema payloads from the PHP runtime (primary contract source, D-C).
 * Used for contracts/fixtures drift checks (D-D).
 */
class SchemaExportCommand extends Command
{
    protected $signature = 'panelume:schema-export
        {--path= : Output directory for schema JSON files}
        {--resource= : Export a single resource slug}';

    protected $description = 'Export Panelume schema payloads from the PHP runtime';

    public function handle(ResourceRegistry $registry, SchemaCompiler $compiler): int
    {
        $path = $this->option('path') ?: base_path('contracts/fixtures/v1');
        $only = $this->option('resource');

        File::ensureDirectoryExists($path);

        $exported = 0;

        foreach ($registry->all() as $resource) {
            if ($only !== null && $resource->slug() !== $only) {
                continue;
            }

            $slug = $resource->slug();
            $table = $compiler->compileTable($resource);
            $resourceSchema = $compiler->compile($resource);

            File::put(
                $path.'/'.$slug.'.table.json',
                json_encode($table, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n",
            );
            File::put(
                $path.'/'.$slug.'.resource.json',
                json_encode($resourceSchema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n",
            );

            $this->line("Exported {$slug}");
            $exported++;
        }

        if ($exported === 0) {
            $this->error('No matching resources to export.');

            return self::FAILURE;
        }

        $this->info("Exported {$exported} resource schema payload(s) to {$path}.");

        return self::SUCCESS;
    }
}
