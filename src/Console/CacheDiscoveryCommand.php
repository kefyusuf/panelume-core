<?php

declare(strict_types=1);

namespace Panelume\Console;

use Illuminate\Console\Command;
use Panelume\Plugins\PluginDiscovery;
use Panelume\Support\DiscoveryManifest;
use Panelume\Support\PageDiscovery;
use Panelume\Support\ResourceDiscovery;
use Panelume\Support\YamlResourceLoader;

final class CacheDiscoveryCommand extends Command
{
    protected $signature = 'panelume:cache';

    protected $description = 'Cache Panelume resource, page, and plugin discovery';

    public function handle(
        DiscoveryManifest $manifest,
        ResourceDiscovery $resources,
        PageDiscovery $pages,
        PluginDiscovery $plugins,
        YamlResourceLoader $yaml,
    ): int {
        $resourceDefinitions = $resources->scan();
        $yaml->buildDeclarations($resourceDefinitions['yaml']);
        $manifest->write($resourceDefinitions, $pages->scan(), $plugins->scan());
        $this->info('Panelume discovery cached successfully.');

        return self::SUCCESS;
    }
}
