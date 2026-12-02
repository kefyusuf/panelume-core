<?php

declare(strict_types=1);

namespace Panelume\Panel;

use Illuminate\Container\Container;
use Panelume\Access\AuthenticatedActorPanelAccessPolicy;
use Panelume\Access\GatePanelAccessPolicy;

final class PanelFactory
{
    /** @var array<string, true> */
    private array $legacyPublicWarnings = [];

    /**
     * @return list<Panel>
     */
    public function fromApplicationConfig(): array
    {
        $panelsConfig = config('fastpanel.panels');

        if ($panelsConfig === null || $panelsConfig === []) {
            $legacyConfig = config('fastpanel');

            if (! is_array($legacyConfig)) {
                throw new PanelConfigurationException('Legacy Panelume configuration must be an array.');
            }

            return [$this->fromLegacyConfig($legacyConfig)];
        }

        if (! is_array($panelsConfig)) {
            throw new PanelConfigurationException('Panelume panels configuration must be an array.');
        }

        $panels = [];

        foreach ($panelsConfig as $id => $panelConfig) {
            if (! is_string($id) || $id === '' || ! is_array($panelConfig)) {
                throw new PanelConfigurationException('Each configured panel requires a non-empty string ID and array configuration.');
            }

            if ($id === 'admin') {
                $panelConfig['prefix'] = config('fastpanel.prefix', $panelConfig['prefix'] ?? 'admin');
                $panelConfig['middleware'] = config('fastpanel.middleware', $panelConfig['middleware'] ?? ['web', 'auth']);
                $panelConfig['mode'] = config('fastpanel.mode', $panelConfig['mode'] ?? 'full');
            }

            $panels[] = $this->fromConfig($id, $panelConfig);
        }

        return $panels;
    }

    /**
     * Strict published/multi-panel construction boundary.
     *
     * @param  array<string, mixed>  $config
     */
    public function fromConfig(string $id, array $config): Panel
    {
        $authConfig = $config['auth'] ?? ['enabled' => true, 'guards' => ['web']];

        if (! is_array($authConfig)) {
            throw new PanelConfigurationException("Panel [{$id}] auth configuration must be an array.");
        }

        if (array_key_exists('access_policy', $authConfig)) {
            throw new PanelConfigurationException("Panel [{$id}] access_policy must be declared once at the panel top level.");
        }

        if (array_key_exists('channel_guards', $authConfig)) {
            throw new PanelConfigurationException("Panel [{$id}] channel_guards must be declared at the panel top level.");
        }

        if (! array_key_exists('access_policy', $config)) {
            throw new PanelConfigurationException("Panel [{$id}] requires one explicit access_policy.");
        }

        $selection = $config['access_policy'];

        if (! is_string($selection) || $selection !== 'gate') {
            throw new PanelConfigurationException("Panel [{$id}] access_policy must be one known scalar alias.");
        }

        if (! array_key_exists('channel_guards', $config) || ! is_array($config['channel_guards'])) {
            throw new PanelConfigurationException("Panel [{$id}] requires top-level channel_guards configuration.");
        }

        $panel = new Panel(
            id: $id,
            prefix: $config['prefix'] ?? $id,
            middleware: $config['middleware'] ?? ['web', 'auth'],
            resources: $config['resources'] ?? ['*'],
            pages: $config['pages'] ?? ['*'],
            branding: $config['branding'] ?? ['title' => ucfirst($id).' Panel'],
            authConfig: $authConfig,
            mode: $config['mode'] ?? 'full',
            accessPolicy: new GatePanelAccessPolicy,
            channelGuards: $config['channel_guards'],
            publicOperations: $this->publicOperations($id, $config),
        );

        $this->assertLaravelGuardsExist($panel);
        $this->warnLegacyPublicOperations($id, $authConfig, $config);

        return $panel;
    }

    /**
     * Explicit compatibility boundary for a single legacy panel.
     *
     * @param  array<string, mixed>  $config
     */
    public function fromLegacyConfig(array $config): Panel
    {
        $authConfig = $config['auth'] ?? ['enabled' => true, 'guards' => ['web']];

        if (! is_array($authConfig)) {
            throw new PanelConfigurationException('Legacy panel auth configuration must be an array.');
        }

        if (array_key_exists('access_policy', $config) || array_key_exists('access_policy', $authConfig)) {
            throw new PanelConfigurationException('Legacy panel policy is fixed and cannot be selected through configuration.');
        }

        if (array_key_exists('channel_guards', $authConfig)) {
            throw new PanelConfigurationException('Legacy panel channel_guards must be declared at the panel top level.');
        }

        $channelGuards = $config['channel_guards'] ?? [];
        if (! is_array($channelGuards)) {
            throw new PanelConfigurationException('Legacy panel channel_guards configuration must be an array.');
        }

        $container = Container::getInstance();

        if ($container->bound('log')) {
            $container->make('log')->warning('fastpanel.panel_access.legacy_policy', [
                'panel_id' => 'admin',
                'adapter' => 'authenticated_actor',
                'migration' => 'configure_explicit_panel_access_policy',
            ]);

        }

        $panel = new Panel(
            id: 'admin',
            prefix: $config['prefix'] ?? 'admin',
            middleware: $config['middleware'] ?? ['web', 'auth'],
            resources: $config['resources'] ?? ['*'],
            pages: $config['pages'] ?? ['*'],
            branding: $config['branding'] ?? ['title' => 'Panelume'],
            authConfig: $authConfig,
            mode: $config['mode'] ?? 'full',
            accessPolicy: new AuthenticatedActorPanelAccessPolicy,
            channelGuards: $channelGuards,
            publicOperations: $this->publicOperations('admin', $config),
        );

        $this->assertLaravelGuardsExist($panel);
        $this->warnLegacyPublicOperations('admin', $authConfig, $config);

        return $panel;
    }

    /** @param array<string, mixed> $authConfig @param array<string, mixed> $config */
    private function warnLegacyPublicOperations(string $panelId, array $authConfig, array $config): void
    {
        if (($authConfig['enabled'] ?? true) !== false
            || array_key_exists('public_operations', $config)
            || isset($this->legacyPublicWarnings[$panelId])) {
            return;
        }

        $container = Container::getInstance();
        if (! $container->bound('log')) {
            return;
        }

        $container->make('log')->warning('fastpanel.panel_access.legacy_public_operations', [
            'panel_id' => $panelId,
            'migration' => 'configure_explicit_public_operations',
            'public_operations' => 'empty',
        ]);
        $this->legacyPublicWarnings[$panelId] = true;
    }

    /**
     * @param  array<string, mixed>  $config
     * @return list<string>
     */
    private function publicOperations(string $id, array $config): array
    {
        $operations = $config['public_operations'] ?? [];

        if (! is_array($operations)) {
            throw new PanelConfigurationException("Panel [{$id}] public operations must be a list.");
        }

        return $operations;
    }

    private function assertLaravelGuardsExist(Panel $panel): void
    {
        $laravelGuards = config('auth.guards', []);
        if (! is_array($laravelGuards)) {
            throw new PanelConfigurationException("Panel [{$panel->id}] cannot validate channel guards against Laravel auth configuration.");
        }

        foreach ($panel->channelGuards() as $channel => $guards) {
            foreach ($guards as $guard) {
                if (! array_key_exists($guard, $laravelGuards)) {
                    throw new PanelConfigurationException("Panel [{$panel->id}] channel [{$channel}] references unknown Laravel guard [{$guard}].");
                }
            }
        }
    }
}
