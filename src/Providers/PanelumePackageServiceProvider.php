<?php

declare(strict_types=1);

namespace Panelume\Providers;

use Illuminate\Support\ServiceProvider;
use Panelume\Access\PanelAccessResponder;
use Panelume\Access\PanelAccessResponsePort;
use Panelume\Console\AuthCommand;
use Panelume\Console\CacheCommand;
use Panelume\Console\CacheDiscoveryCommand;
use Panelume\Console\CoverageCommand;
use Panelume\Console\FilamentImportCommand;
use Panelume\Console\GenerateFromModelCommand;
use Panelume\Console\InspectRegistriesCommand;
use Panelume\Console\InstallCommand;
use Panelume\Console\MakeActionCommand;
use Panelume\Console\MakePageCommand;
use Panelume\Console\MakePanelCommand;
use Panelume\Console\MakeRelationManagerCommand;
use Panelume\Console\MakeResourceCommand;
use Panelume\Console\MakeUserCommand;
use Panelume\Console\MakeWidgetCommand;
use Panelume\Console\PluginCommand;
use Panelume\Console\SchemaExportCommand;
use Panelume\Http\Middleware\CacheSchema;
use Panelume\Services\ActivityLogger;
use Panelume\Support\PackageClassAvailability;
use Panelume\Theme\ThemeMiddleware;

class PanelumePackageServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PanelAccessResponsePort::class, PanelAccessResponder::class);
        $this->app->singleton(ActivityLogger::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $commands = [
                InstallCommand::class,
                GenerateFromModelCommand::class,
                CoverageCommand::class,
                FilamentImportCommand::class,
                PluginCommand::class,
                AuthCommand::class,
                MakeActionCommand::class,
                MakePageCommand::class,
                MakePanelCommand::class,
                MakeRelationManagerCommand::class,
                MakeResourceCommand::class,
                MakeUserCommand::class,
                MakeWidgetCommand::class,
                InspectRegistriesCommand::class,
                CacheCommand::class,
                CacheDiscoveryCommand::class,
                SchemaExportCommand::class,
            ];

            $this->commands(array_values(array_filter(
                $commands,
                fn (string $command): bool => $this->app->make(PackageClassAvailability::class)->isAvailable($command)
            )));
        }

        $this->loadViewsFrom($this->packagePath('resources/views'), 'fastpanel');
        $this->loadTranslationsFrom($this->packagePath('resources/lang'), 'fastpanel');

        $router = $this->app['router'];
        $router->pushMiddlewareToGroup('fastpanel', ThemeMiddleware::class);
        $router->aliasMiddleware('fastpanel.cache-schema', CacheSchema::class);

        $this->publishes([
            $this->packagePath('config/fastpanel.php') => config_path('fastpanel.php'),
        ], 'fastpanel-config');

        $this->publishes([
            $this->packagePath('resources/dist') => public_path('vendor/fastpanel'),
        ], 'fastpanel-assets');

        $this->loadMigrationsFrom($this->packagePath('database/migrations'));
    }

    private function packagePath(string $path = ''): string
    {
        $basePath = dirname(__DIR__, 2);

        return $path === '' ? $basePath : $basePath.'/'.$path;
    }
}
