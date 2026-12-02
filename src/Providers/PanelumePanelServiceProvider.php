<?php

declare(strict_types=1);

namespace Panelume\Providers;

use Illuminate\Support\ServiceProvider;
use Panelume\Access\AuthenticationEntryDefinitions;
use Panelume\Access\AuthenticationEntryRegistry;
use Panelume\Access\ExecutionContextHolder;
use Panelume\Access\PanelOperationRegistry;
use Panelume\Access\PanelRouteInventoryValidator;
use Panelume\Notifications\PanelVerificationContext;
use Panelume\Notifications\PanelVerificationUrlResolver;
use Panelume\Panel\PanelApiRouteRegistrar;
use Panelume\Panel\PanelAuthRouteRegistrar;
use Panelume\Panel\PanelBootstrapper;
use Panelume\Panel\PanelFactory;
use Panelume\Panel\PanelPageRouteRegistrar;
use Panelume\Panel\PanelRegistry;
use Panelume\Panel\PanelRouteContextResolver;
use Panelume\Panel\PanelRouteRegistrar;
use Panelume\Panel\PanelViewRouteRegistrar;
use Panelume\Permissions\PermissionsServiceProvider;
use Panelume\Support\PermissionBootstrapper;

class PanelumePanelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(ExecutionContextHolder::class);
        $this->app->scoped(PanelVerificationContext::class);
        $this->app->singleton(PanelVerificationUrlResolver::class);
        $this->app->singleton(PanelOperationRegistry::class);
        $this->app->singleton(AuthenticationEntryRegistry::class);
        $this->app->singleton(AuthenticationEntryDefinitions::class);
        $this->app->singleton(PanelRouteInventoryValidator::class);
        $this->app->singleton(PanelFactory::class);

        $this->app->singleton(PermissionBootstrapper::class);

        $this->app->singleton(PanelRegistry::class, function () {
            return new PanelRegistry;
        });

        $this->app->singleton(PanelRouteContextResolver::class);

        $this->app->singleton(PanelApiRouteRegistrar::class);
        $this->app->singleton(PanelAuthRouteRegistrar::class);
        $this->app->singleton(PanelPageRouteRegistrar::class);
        $this->app->singleton(PanelViewRouteRegistrar::class);
        $this->app->singleton(PanelRouteRegistrar::class);

        $this->app->singleton(PanelBootstrapper::class, function ($app) {
            return new PanelBootstrapper(
                $app->make(PanelRegistry::class),
                $app->make(PanelRouteRegistrar::class),
                panelFactory: $app->make(PanelFactory::class),
            );
        });
    }

    public function boot(): void
    {
        $this->app->booted(function (): void {
            $this->app->make(PanelVerificationUrlResolver::class)->install();
        });

        $this->app->booted(function () {
            if (!class_exists(PermissionsServiceProvider::class)) {
                $this->app->make(PermissionBootstrapper::class)->boot();
            }

            $this->app->make(PanelBootstrapper::class)->boot();
        });
    }
}
