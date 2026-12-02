<?php

declare(strict_types=1);

namespace Panelume\Providers;

use Illuminate\Support\ServiceProvider;
use Panelume\Dashboard\DashboardManager;
use Panelume\Forms\FieldRegistration;
use Panelume\Media\MediaLibraryManager;
use Panelume\Media\PendingMediaManager;
use Panelume\Pages\PageRegistry;
use Panelume\Plugins\PluginDiscovery;
use Panelume\Registries\ActionRegistry;
use Panelume\Registries\ColumnRegistry;
use Panelume\Registries\FieldRegistry;
use Panelume\Registries\FilterRegistry;
use Panelume\Resources\NestedResourceContextResolver;
use Panelume\Resources\ResourceRegistry;
use Panelume\Support\AppClassLocator;
use Panelume\Support\PackageClassAvailability;
use Panelume\Support\PageDiscovery;
use Panelume\Support\ResourceDiscovery;
use Panelume\Tables\Query\TableDataResolver;
use Panelume\Tables\Query\TableDataResponseFactory;
use Panelume\Tenancy\NullTenancyAdapter;
use Panelume\Tenancy\StanclTenancyAdapter;
use Panelume\Tenancy\TenancyAdapter;
use Panelume\Tenancy\TenantQueryScope;
use Panelume\Theme\ThemeService;

class PanelumeRegistryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ResourceRegistry::class, function () {
            return new ResourceRegistry;
        });

        $this->app->singleton(TenancyAdapter::class, function () {
            if (StanclTenancyAdapter::isAvailable()) {
                return new StanclTenancyAdapter((string) config('fastpanel.tenancy.foreign_key', 'tenant_id'));
            }

            return new NullTenancyAdapter;
        });

        $this->app->singleton(TenantQueryScope::class, function ($app) {
            return new TenantQueryScope($app->make(TenancyAdapter::class));
        });

        $this->app->singleton(NestedResourceContextResolver::class, function ($app) {
            return new NestedResourceContextResolver(
                $app->make(ResourceRegistry::class),
                $app->make(TenantQueryScope::class),
            );
        });

        $this->app->singleton(AppClassLocator::class);
        $this->app->singleton(PackageClassAvailability::class);

        $this->app->singleton(DashboardManager::class, function () {
            return new DashboardManager;
        });

        $this->app->singleton(PendingMediaManager::class, function () {
            return new PendingMediaManager;
        });

        $this->app->singleton(MediaLibraryManager::class, function ($app) {
            return new MediaLibraryManager($app->make(PendingMediaManager::class));
        });

        $this->app->singleton(PageRegistry::class, function () {
            return new PageRegistry;
        });

        $this->app->singleton(ResourceDiscovery::class);
        $this->app->singleton(PageDiscovery::class);
        $this->app->singleton(PluginDiscovery::class);

        $this->app->singleton(FieldRegistry::class);
        $this->app->singleton(ColumnRegistry::class);
        $this->app->singleton(FilterRegistry::class);
        $this->app->singleton(ActionRegistry::class);
        $this->app->singleton(TableDataResolver::class);
        $this->app->singleton(TableDataResponseFactory::class);
        $this->app->singleton(ThemeService::class);
    }

    public function boot(): void
    {
        $this->app->make(FieldRegistration::class)->register(
            $this->app->make(FieldRegistry::class)
        );
    }
}
