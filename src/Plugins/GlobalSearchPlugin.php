<?php

declare(strict_types=1);

namespace Panelume\Plugins;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\Facades\Route;
use Panelume\Panel\Panel;
use Panelume\Panel\PanelFactory;
use Panelume\Panel\PanelRegistry;
use Panelume\Panel\PanelRouteRegistrar;
use Panelume\Search\GlobalSearchRequestHandler;
use Panelume\Support\PanelPath;

class GlobalSearchPlugin extends BasePlugin
{
    public function boot(Kernel $kernel): void
    {
        foreach ($this->panels() as $panel) {
            $this->registerPanelRoutes($panel);
        }
    }

    private function registerPanelRoutes(Panel $panel): void
    {
        $registrar = app(PanelRouteRegistrar::class);

        Route::middleware($registrar->protectedMiddleware($panel))
            ->prefix($panel->prefix)
            ->group(function () use ($panel, $registrar) {
                $handler = function () use ($panel) {
                    $limit = request('limit');
                    $limit = is_scalar($limit) ? min(50, max(1, (int) $limit)) : null;

                    return response()->json([
                        'results' => app(GlobalSearchRequestHandler::class)
                            ->search((string) request('q', ''), $panel, $limit),
                    ]);
                };

                foreach (['search', 'global-search'] as $path) {
                    $registrar->attachAccessMetadata(
                        Route::get("/api/{$path}", $handler),
                        $panel,
                        $registrar->channel($panel),
                        $registrar->coreOperation('global-search', 'read', authorizer: static fn (?object $actor): bool => $actor !== null),
                    );
                }
            });
    }

    public function name(): string
    {
        return 'global-search';
    }

    public function version(): string
    {
        return '2.1.0';
    }

    public function description(): string
    {
        return 'Global search across opted-in panel resources with grouped results and keyboard navigation.';
    }

    public function navigationItems(): array
    {
        $panels = $this->panels();
        $items = [];

        foreach ($panels as $panel) {
            if ($panel->isHeadless()) {
                continue;
            }

            $items[] = [
                'label' => 'Search'.(count($panels) > 1 ? " ({$panel->id})" : ''),
                'icon' => 'search',
                'url' => PanelPath::url('global-search', $panel->prefix),
                'group' => null,
            ];
        }

        return $items;
    }

    private function panels(): array
    {
        $panelRegistry = app(PanelRegistry::class);
        $panels = $panelRegistry->all();

        if ($panels !== []) {
            return $panels;
        }

        return app(PanelFactory::class)->fromApplicationConfig();
    }
}
