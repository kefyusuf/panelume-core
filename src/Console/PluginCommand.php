<?php

declare(strict_types=1);

namespace Panelume\Console;

use Illuminate\Console\Command;
use Panelume\Plugins\PluginMarketplace;
use Panelume\Plugins\PluginRegistry;

class PluginCommand extends Command
{
    protected $signature = 'panelume:plugin
        {action : list | search | install | remove | update}
        {package? : Package name (for install/remove/update) or search term (for search)}';

    protected $description = 'Manage Panelume plugins';

    public function handle(PluginMarketplace $marketplace, PluginRegistry $registry): int
    {
        $action = $this->argument('action');

        $result = match ($action) {
            'list' => $this->listPlugins($registry),
            'search' => $this->searchPlugins($marketplace),
            'install' => $this->installPlugin($marketplace),
            'remove' => $this->removePlugin($marketplace),
            'update' => $this->updatePlugin($marketplace),
            default => null,
        };

        if ($result === null) {
            $this->error("Unknown action: {$action}");

            return self::FAILURE;
        }

        return $result;
    }

    private function listPlugins(PluginRegistry $registry): int
    {
        $plugins = $registry->getPlugins();

        if (empty($plugins)) {
            $this->info('No plugins registered.');

            return self::SUCCESS;
        }

        $rows = [];
        foreach ($plugins as $name => $plugin) {
            $rows[] = [
                $name,
                $plugin->version(),
                $plugin->description(),
                $registry->isEnabled($name) ? '<info>✓</info>' : '<fg=red>✗</>',
            ];
        }

        $this->table(['Name', 'Version', 'Description', 'Enabled'], $rows);

        return self::SUCCESS;
    }

    private function searchPlugins(PluginMarketplace $marketplace): int
    {
        $term = $this->argument('package');

        if (!$term) {
            $this->error('Search term required.');

            return self::FAILURE;
        }

        $this->info("Searching Packagist for '{$term}'...");

        $result = $marketplace->search($term);

        if (empty($result['results'])) {
            $this->warn('No plugins found.');

            return self::SUCCESS;
        }

        $this->info("Found {$result['total']} plugin(s):");
        $this->newLine();

        $rows = [];
        foreach ($result['results'] as $pkg) {
            $installed = $marketplace->isInstalled($pkg['name']) ? '<info>installed</info>' : '';
            $rows[] = [
                $pkg['name'],
                $pkg['description'] ?? '',
                $pkg['version'] ?? '',
                $installed,
            ];
        }

        $this->table(['Package', 'Description', 'Version', 'Status'], $rows);

        return self::SUCCESS;
    }

    private function installPlugin(PluginMarketplace $marketplace): int
    {
        $package = $this->argument('package');

        if (!$package) {
            $this->error('Package name required.');

            return self::FAILURE;
        }

        if ($marketplace->isInstalled($package)) {
            $this->warn("Plugin [{$package}] is already installed.");

            return self::SUCCESS;
        }

        $this->info("Installing {$package}...");

        $result = $marketplace->install($package);

        if ($result['success']) {
            $this->info("Plugin [{$package}] installed successfully.");

            return self::SUCCESS;
        }

        $this->error("Installation failed: {$result['output']}");

        return self::FAILURE;
    }

    private function removePlugin(PluginMarketplace $marketplace): int
    {
        $package = $this->argument('package');

        if (!$package) {
            $this->error('Package name required.');

            return self::FAILURE;
        }

        if (!$marketplace->isInstalled($package)) {
            $this->warn("Plugin [{$package}] is not installed.");

            return self::SUCCESS;
        }

        $this->info("Removing {$package}...");

        $result = $marketplace->remove($package);

        if ($result['success']) {
            $this->info("Plugin [{$package}] removed successfully.");

            return self::SUCCESS;
        }

        $this->error("Removal failed: {$result['output']}");

        return self::FAILURE;
    }

    private function updatePlugin(PluginMarketplace $marketplace): int
    {
        $package = $this->argument('package');

        if (!$package) {
            $this->error('Package name required.');

            return self::FAILURE;
        }

        $this->info("Updating {$package}...");

        $result = $marketplace->update($package);

        if ($result['success']) {
            $this->info("Plugin [{$package}] updated successfully.");

            return self::SUCCESS;
        }

        $this->error("Update failed: {$result['output']}");

        return self::FAILURE;
    }
}
