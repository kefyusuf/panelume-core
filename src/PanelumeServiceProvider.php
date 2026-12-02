<?php

declare(strict_types=1);

namespace Panelume;

use Illuminate\Support\ServiceProvider;
use Panelume\Providers\PanelumePackageServiceProvider;
use Panelume\Providers\PanelumePanelServiceProvider;
use Panelume\Providers\PanelumePluginServiceProvider;
use Panelume\Providers\PanelumeRegistryServiceProvider;

class PanelumeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/fastpanel.php',
            'fastpanel'
        );

        $this->app->register(PanelumeRegistryServiceProvider::class);
        $this->app->register(PanelumePackageServiceProvider::class);
        $this->app->register(PanelumePluginServiceProvider::class);
        $this->app->register(PanelumePanelServiceProvider::class);
    }
}
