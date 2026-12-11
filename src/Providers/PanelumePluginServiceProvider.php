<?php

declare(strict_types=1);

namespace Panelume\Providers;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\ServiceProvider;
use Panelume\Plugins\DefaultPluginRegistrar;
use Panelume\Plugins\PluginDiscovery;
use Panelume\Plugins\PluginMarketplace;
use Panelume\Plugins\PluginMarketplaceClient;
use Panelume\Plugins\PluginRegistry;
use Panelume\Plugins\PluginStateStore;
use Panelume\Support\AiBindingRegistrar;
use Panelume\Support\DefaultWidgetRegistrar;
use Panelume\Support\DiscoveryManifest;
use Panelume\Support\EventBusBindingRegistrar;
use Panelume\Support\EventListenerRegistrar;
use Panelume\Support\PageDiscovery;
use Panelume\Support\ResourceDiscovery;

class PanelumePluginServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PluginStateStore::class);

        $this->app->singleton(PluginRegistry::class, function ($app) {
            return new PluginRegistry($app->make(PluginStateStore::class));
        });

        $this->app->singleton(DefaultPluginRegistrar::class);
        $this->app->singleton(DefaultWidgetRegistrar::class);
        $this->app->singleton(EventListenerRegistrar::class);

        $this->app->singleton(PluginMarketplace::class, function ($app) {
            return new PluginMarketplace(
                $app->make(PluginMarketplaceClient::class),
                $app->make(PluginRegistry::class),
            );
        });

        $this->app->singleton(PluginMarketplaceClient::class, function () {
            return new PluginMarketplaceClient;
        });

        $this->app->singleton(AiBindingRegistrar::class);
        $this->app->singleton(EventBusBindingRegistrar::class);

        $this->app->make(AiBindingRegistrar::class)->register();
        $this->app->make(EventBusBindingRegistrar::class)->register();
    }

    public function boot(): void
    {
        $this->app->make(EventListenerRegistrar::class)->register();

        $manifest = $this->app->make(DiscoveryManifest::class)->load();
        $this->app->make(ResourceDiscovery::class)->discover($manifest['resources'] ?? null);
        $this->app->make(PageDiscovery::class)->discover($manifest['pages'] ?? null);
        $this->app->make(DefaultPluginRegistrar::class)->register();
        $this->app->make(PluginDiscovery::class)->discover($manifest['plugins'] ?? null);

        $this->app->booted(function () {
            $this->app->make(PluginRegistry::class)->bootPlugins(
                $this->app->make(Kernel::class)
            );
        });

        $this->app->make(DefaultWidgetRegistrar::class)->register();
    }
}
