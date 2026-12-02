<?php

declare(strict_types=1);

namespace Panelume\Plugins;

use Illuminate\Support\Facades\Log;
use Panelume\Models\PluginState;

class PluginMarketplace
{
    public function __construct(
        private PluginMarketplaceClient $client,
        private PluginRegistry $registry,
    ) {}

    public function search(string $term, int $page = 1, int $perPage = 15): array
    {
        return $this->client->search($term, $page, $perPage);
    }

    public function install(string $package): array
    {
        $result = $this->client->install($package);

        if ($result['success']) {
            try {
                PluginState::updateOrCreate(
                    ['name' => $package],
                    ['enabled' => true]
                );
            } catch (\Exception $e) {
                Log::warning('PluginMarketplace: Failed to persist install state', [
                    'package' => $package, 'error' => $e->getMessage(),
                ]);
            }

            // Run plugin install hook if registered
            $plugin = $this->registry->getPlugin($this->packageToName($package));
            if ($plugin && method_exists($plugin, 'install')) {
                try {
                    $plugin->install();
                } catch (\Exception $e) {
                    Log::warning('PluginMarketplace: Plugin install hook failed', [
                        'package' => $package, 'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        return $result;
    }

    public function remove(string $package): array
    {
        // Run plugin uninstall hook if registered
        $plugin = $this->registry->getPlugin($this->packageToName($package));
        if ($plugin && method_exists($plugin, 'uninstall')) {
            try {
                $plugin->uninstall();
            } catch (\Exception $e) {
                Log::warning('PluginMarketplace: Plugin uninstall hook failed', [
                    'package' => $package, 'error' => $e->getMessage(),
                ]);
            }
        }

        $result = $this->client->remove($package);

        if ($result['success']) {
            try {
                PluginState::where('name', $package)->delete();
            } catch (\Exception $e) {
                Log::warning('PluginMarketplace: Failed to clean install state', [
                    'package' => $package, 'error' => $e->getMessage(),
                ]);
            }
        }

        return $result;
    }

    public function update(string $package): array
    {
        $result = $this->client->update($package);

        if ($result['success']) {
            // Re-run plugin install hook if version changed
            $plugin = $this->registry->getPlugin($this->packageToName($package));
            if ($plugin && method_exists($plugin, 'install')) {
                try {
                    $plugin->install();
                } catch (\Exception $e) {
                    Log::warning('PluginMarketplace: Plugin update hook failed', [
                        'package' => $package, 'error' => $e->getMessage(),
                    ]);
                }
            }

            try {
                PluginState::updateOrCreate(
                    ['name' => $package],
                    ['updated_at' => now()]
                );
            } catch (\Exception $e) {
                Log::warning('PluginMarketplace: Failed to update state', [
                    'package' => $package, 'error' => $e->getMessage(),
                ]);
            }
        }

        return $result;
    }

    public function isInstalled(string $package): bool
    {
        return PluginState::where('name', $package)->exists();
    }

    public function installed(): array
    {
        try {
            return PluginState::all()
                ->pluck('name')
                ->values()
                ->all();
        } catch (\Exception $e) {
            return [];
        }
    }

    private function packageToName(string $package): string
    {
        $parts = explode('/', $package);

        return end($parts);
    }
}
