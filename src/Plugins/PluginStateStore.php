<?php

declare(strict_types=1);

namespace Panelume\Plugins;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PluginStateStore
{
    private ?Collection $states = null;

    public function all(): Collection
    {
        $this->loadStates();

        return $this->states ?? collect();
    }

    public function state(string $name): mixed
    {
        return $this->all()->firstWhere('name', $name);
    }

    public function isEnabled(string $name): bool
    {
        $state = $this->state($name);
        if (!$state) {
            return true;
        }

        return (bool) (is_array($state) ? ($state['enabled'] ?? true) : ($state->enabled ?? true));
    }

    public function setEnabled(string $name, bool $enabled): void
    {
        try {
            DB::table('fastpanel_plugin_states')
                ->updateOrInsert(['name' => $name], ['enabled' => $enabled, 'updated_at' => now()]);
            $this->states = null;
        } catch (\Exception $e) {
            Log::warning('PluginStateStore: Failed to update plugin state', [
                'name' => $name, 'error' => $e->getMessage(),
            ]);
        }
    }

    public function setConfig(string $name, array $config): void
    {
        try {
            DB::table('fastpanel_plugin_states')
                ->updateOrInsert(['name' => $name], ['config' => json_encode($config), 'updated_at' => now()]);
            $this->states = null;
        } catch (\Exception $e) {
            Log::warning('PluginStateStore: Failed to set config', [
                'name' => $name, 'error' => $e->getMessage(),
            ]);
        }
    }

    public function getConfig(string $name): array
    {
        $state = $this->state($name);
        if (!$state) {
            return [];
        }

        $config = is_array($state) ? ($state['config'] ?? null) : ($state->config ?? null);
        if ($config) {
            return json_decode($config, true) ?? [];
        }

        return [];
    }

    private function loadStates(): void
    {
        if ($this->states !== null) {
            return;
        }

        try {
            $this->states = DB::table('fastpanel_plugin_states')->get();
        } catch (\Exception) {
            $this->states = collect();
        }
    }
}
