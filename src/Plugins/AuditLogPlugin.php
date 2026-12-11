<?php

declare(strict_types=1);

namespace Panelume\Plugins;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Panelume\Http\Controllers\ActivityController;
use Panelume\Panel\Panel;
use Panelume\Panel\PanelFactory;
use Panelume\Panel\PanelRegistry;
use Panelume\Panel\PanelRouteRegistrar;

class AuditLogPlugin extends BasePlugin
{
    public function name(): string
    {
        return 'audit-log';
    }

    public function version(): string
    {
        return '1.0.0';
    }

    public function description(): string
    {
        return 'Activity logging for CRUD operations with per-panel audit trails.';
    }

    public function boot(Kernel $kernel): void
    {
        foreach ($this->panels() as $panel) {
            $this->registerRoutes($panel);
        }
    }

    private function registerRoutes(Panel $panel): void
    {
        $registrar = app(PanelRouteRegistrar::class);

        Route::middleware($registrar->protectedMiddleware($panel))
            ->prefix($panel->prefix)
            ->group(function () use ($panel, $registrar) {
                if (!$panel->isHeadless()) {
                    $view = Route::get('/activities', function () {
                        return view('fastpanel::activities');
                    });
                    $registrar->attachAccessMetadata(
                        $view,
                        $panel,
                        $registrar->channel($panel),
                        $registrar->coreOperation('audit-log', 'view', authorizer: $this->auditAuthorizer()),
                    );
                }

                $registrar->attachAccessMetadata(
                    Route::get('/api/activities', [ActivityController::class, 'index']),
                    $panel,
                    $registrar->channel($panel),
                    $registrar->coreOperation('audit-log', 'index', authorizer: $this->auditAuthorizer()),
                );
                $registrar->attachAccessMetadata(
                    Route::get('/api/activities/{id}', [ActivityController::class, 'show'])->whereNumber('id'),
                    $panel,
                    $registrar->channel($panel),
                    $registrar->coreOperation('audit-log', 'show', authorizer: $this->auditAuthorizer()),
                );
            });
    }

    public function navigationItems(): array
    {
        if (!app()->bound(PanelRegistry::class)) {
            return [];
        }

        $items = [];
        $registry = app(PanelRegistry::class);

        foreach ($registry->all() as $panel) {
            $prefix = trim($panel->prefix, '/');
            $items[] = [
                'label' => 'Activity Log',
                'slug' => "activities-{$panel->id}",
                'url' => '/'.$prefix.'/activities',
                'group' => 'Settings',
            ];
        }

        return $items;
    }

    /** @return list<Panel> */
    private function panels(): array
    {
        $panels = app(PanelRegistry::class)->all();

        return $panels !== [] ? $panels : app(PanelFactory::class)->fromApplicationConfig();
    }

    private function auditAuthorizer(): \Closure
    {
        return static fn (?object $actor): bool => $actor instanceof Authenticatable
            && Gate::has('viewFastPanelAudit')
            && Gate::forUser($actor)->allows('viewFastPanelAudit');
    }
}
