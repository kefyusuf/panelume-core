<?php

declare(strict_types=1);

namespace Panelume\Console;

use Illuminate\Cache\TaggableStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Panelume\Resources\ResourceRegistry;
use Panelume\Schema\SchemaCompiler;
use Panelume\Support\DiscoveryManifest;

class CacheCommand extends Command
{
    protected $signature = 'panelume:cache:clear
        {--schema : Clear only schema cache}
        {--all : Clear all Panelume caches}';

    protected $description = 'Clear Panelume caches';

    public function handle(DiscoveryManifest $manifest): int
    {
        $this->clearSchemaCache();
        if (! $this->option('schema') || $this->option('all')) {
            $manifest->clear();
        }

        $this->info('Panelume caches cleared successfully.');

        return self::SUCCESS;
    }

    private function clearSchemaCache(): void
    {
        $cleared = 0;

        foreach (app(ResourceRegistry::class)->all() as $resource) {
            $key = SchemaCompiler::tableCacheKey($resource->slug());
            Cache::forget($key);
            $cleared++;
        }

        if (Cache::getStore() instanceof TaggableStore) {
            Cache::tags(['fastpanel:schema'])->flush();
            $this->line('Cleared tagged schema cache entries.');
        }

        $this->line("Cleared {$cleared} compiled schema cache key(s).");
    }
}
