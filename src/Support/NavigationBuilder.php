<?php

declare(strict_types=1);

namespace Panelume\Support;

use Illuminate\Support\Facades\Auth;
use Panelume\Panel\Panel;
use Panelume\Resources\ResourceRegistry;

class NavigationBuilder
{
    private string $prefix;

    private ?Panel $panel;

    public function __construct(
        private ResourceRegistry $registry,
        string $prefix = 'admin',
        ?Panel $panel = null,
        private ?ResourceAuthorizer $authorizer = null,
    ) {
        $this->authorizer ??= new ResourceAuthorizer;
        $this->prefix = $panel ? $panel->prefix : $prefix;
        $this->panel = $panel;
    }

    public function build(): array
    {
        $items = [
            [
                'label' => 'Dashboard',
                'slug' => 'dashboard',
                'url' => '/'.trim($this->prefix, '/').'/dashboard',
                'group' => null,
            ],
        ];

        $resources = $this->registry->all();
        if ($this->panel && $this->panel->resources !== ['*']) {
            $resources = array_filter($resources, fn ($r) => in_array(get_class($r), $this->panel->resources));
        }

        foreach ($resources as $resource) {
            $slug = $resource->slug();

            // Phase 13 — nested resources stay out of top-level nav unless opted in.
            if ($resource->isNested() && ! ($resource->getNested()?->showInTopNavigation() ?? false)) {
                continue;
            }

            // Skip resources user can't view (only if panel is set and user is authenticated)
            if ($this->panel && Auth::check()) {
                if (! $this->authorizer->allows(Auth::user(), 'viewAny', $resource, $this->panel->id)) {
                    continue;
                }
            }

            $items[] = [
                'label' => $resource->navigationLabel(),
                'slug' => $slug,
                'url' => '/'.trim($this->prefix, '/').'/'.$slug,
                'group' => $resource->navigationGroup(),
            ];
        }

        return $items;
    }
}
