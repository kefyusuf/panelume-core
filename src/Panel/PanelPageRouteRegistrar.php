<?php

declare(strict_types=1);

namespace Panelume\Panel;

use Illuminate\Support\Facades\Route;
use Panelume\Pages\PageRegistry;

class PanelPageRouteRegistrar
{
    public function __construct(
        private PageRegistry $registry
    ) {}

    public function prime(PanelRouteRegistrar $registrar): void
    {
        $registrar->coreOperation('pages', 'show', authorizer: static fn (?object $actor): bool => $actor !== null);
    }

    public function register(Panel $panel, PanelRouteRegistrar $registrar): void
    {
        $registry = $this->registry;

        $route = Route::get('/{slug}', function (string $slug) use ($registry) {
            $page = $registry->findBySlug($slug);
            if (!$page) {
                abort(404);
            }

            $view = $page->getView();
            if (!$view) {
                abort(404, 'Page has no view configured.');
            }

            return view($view, [
                'page' => $page,
                'headerActions' => $page->getHeader()?->getActions() ?? [],
                'footerActions' => $page->getFooter()?->getActions() ?? [],
            ]);
        });

        $registrar->attachAccessMetadata(
            $route,
            $panel,
            $registrar->channel($panel),
            $registrar->coreOperation('pages', 'show', authorizer: static fn (?object $actor): bool => $actor !== null),
        );
    }
}
