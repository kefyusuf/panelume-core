<?php

declare(strict_types=1);

namespace Panelume\Plugins;

use Illuminate\Container\Container;
use Panelume\Permissions\PermissionsServiceProvider;
use Panelume\Support\PackageClassAvailability;

class DefaultPluginRegistrar
{
    public function __construct(
        private PluginRegistry $pluginRegistry,
        private PackageClassAvailability $availability
    ) {}

    public function register(): void
    {
        foreach ([
            BadgeColumnPlugin::class,
            ExportCsvPlugin::class,
            SoftDeletePlugin::class,
            GlobalSearchPlugin::class,
            AuditLogPlugin::class,
        ] as $pluginClass) {
            $this->registerPlugin($pluginClass);
        }

        if (class_exists(PermissionsServiceProvider::class)) {
            $this->warnDeprecatedPermissionsPackage();
        } else {
            $this->registerPlugin(PermissionPlugin::class);
        }
    }

    /**
     * Point users of the deprecated standalone package to the built-in plugin.
     */
    private function warnDeprecatedPermissionsPackage(): void
    {
        $container = Container::getInstance();
        if (!$container->bound('log')) {
            return;
        }

        $container->make('log')->warning('fastpanel.plugins.deprecated_permissions_package', [
            'package' => 'panelume/permissions',
            'impact' => 'the installed standalone package owns permission management until removed',
            'migration' => 'remove panelume/permissions and rely on the built-in Panelume\Plugins\PermissionPlugin',
        ]);
    }

    private function registerPlugin(string $pluginClass): void
    {
        if (!$this->availability->isAvailable($pluginClass)) {
            return;
        }

        $this->pluginRegistry->registerPlugin(app($pluginClass));
    }
}
