<?php

declare(strict_types=1);

namespace Panelume\Panel;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Panelume\Dashboard\DashboardManager;
use Panelume\Resources\NestedResourceContextResolver;
use Panelume\Resources\ResourceRegistry;
use Panelume\Support\ResourceAuthorizer;
use Panelume\Tables\Query\TableDataResolver;

class PanelViewRouteRegistrar
{
    private const TREE_SERVICE_CLASS = 'Panelume\\Tree\\TreeService';

    public function prime(PanelRouteRegistrar $registrar): void
    {
        $verbs = ['plugins', 'themes', 'dashboard', 'resource-detail', 'resource-index'];
        if ($this->classAvailable(self::TREE_SERVICE_CLASS)) {
            $verbs[] = 'tree';
        }

        foreach ($verbs as $verb) {
            $registrar->coreOperation('views', $verb, authorizer: static fn (?object $actor): bool => $actor !== null);
        }
    }

    public function register(Panel $panel, PanelRouteRegistrar $registrar): void
    {
        $this->route($registrar, $panel, 'plugins', Route::get('/plugins', static function () {
            return view('fastpanel::plugins');
        }));

        if ($this->classAvailable(self::TREE_SERVICE_CLASS)) {
            $treeServiceClass = self::TREE_SERVICE_CLASS;

            $this->route($registrar, $panel, 'tree', Route::get('/tree/{resource}', static function (string $resource, ResourceRegistry $resourceRegistry) use ($treeServiceClass) {
                $found = $resourceRegistry->findBySlug($resource);
                $treeNodes = [];

                if ($found) {
                    $service = app($treeServiceClass);
                    $treeNodes = call_user_func([$service, 'buildTree'], $found->model());
                }

                return view('fastpanel::tree-page', [
                    'resource' => $resource,
                    'treeNodes' => $treeNodes,
                ]);
            }));
        }

        $this->route($registrar, $panel, 'themes', Route::get('/settings/themes', static function () {
            return view('fastpanel::theme-editor', ['themeId' => 0]);
        }));

        $this->route($registrar, $panel, 'dashboard', Route::get('/dashboard', static function (DashboardManager $dashboardManager) {
            return view('fastpanel::dashboard', [
                'initialWidgets' => $dashboardManager->render(),
            ]);
        }));

        // Phase 13 — nested view routes must register BEFORE the flat
        // `/{resource}/{id}` catch-all so parent/child paths win.
        $this->route($registrar, $panel, 'resource-detail', Route::get('/{parent}/{parentId}/{resource}/{id}', static function (string $parent, int $parentId, string $resource, string $id, ResourceRegistry $resourceRegistry) {
            $relations = [];
            $found = $resourceRegistry->findBySlug($resource);
            $parentResource = $resourceRegistry->findBySlug($parent);
            $parentTitle = null;

            if ($found) {
                $relations = array_map(fn ($relation) => $relation->toSchema(), $found->relations());
            }

            if ($parentResource) {
                try {
                    $parentRecord = $parentResource->model()::query()->find($parentId);
                    $titleAttr = $found !== null && $found->getNested() !== null
                        ? $found->getNested()->parentTitleAttribute()
                        : 'name';
                    $parentTitle = $parentRecord === null ? null : ($parentRecord->{$titleAttr} ?? null);
                } catch (\Throwable) {
                    $parentTitle = null;
                }
            }

            return view('fastpanel::detail-page', [
                'resource' => $resource,
                'id' => $id,
                'relations' => $relations,
                'hasInfolist' => $found && $found->getInfolist() !== null,
                'nestedParent' => [
                    'slug' => $parent,
                    'id' => $parentId,
                    'title' => $parentTitle,
                ],
            ]);
        })->where('id', '[0-9]+')->where('parentId', '[0-9]+'));

        $this->route($registrar, $panel, 'resource-index', Route::get('/{parent}/{parentId}/{resource}', static function (string $parent, int $parentId, string $resource, ResourceRegistry $resourceRegistry, TableDataResolver $tableDataResolver, PanelRouteContextResolver $panelRouteContextResolver, ResourceAuthorizer $resourceAuthorizer) {
            $found = $resourceRegistry->findBySlug($resource);
            $panel = $panelRouteContextResolver->resolve(request());
            $initialData = null;
            $parentTitle = null;
            $parentResource = $resourceRegistry->findBySlug($parent);

            if ($parentResource) {
                try {
                    $parentRecord = $parentResource->model()::query()->find($parentId);
                    $titleAttr = $found !== null && $found->getNested() !== null
                        ? $found->getNested()->parentTitleAttribute()
                        : 'name';
                    $parentTitle = $parentRecord === null ? null : ($parentRecord->{$titleAttr} ?? null);
                } catch (\Throwable) {
                    $parentTitle = null;
                }
            }

            if ($found && $found->isNested()) {
                try {
                    $context = (new NestedResourceContextResolver($resourceRegistry))
                        ->resolve($parent, $parentId, $resource);
                    $initialData = $tableDataResolver->preview($found, 15, $context);
                } catch (\Exception) {
                    $initialData = null;
                }
            }

            return view('fastpanel::resource-page', [
                'resource' => $resource,
                'initialData' => $initialData,
                'nestedParent' => [
                    'slug' => $parent,
                    'id' => $parentId,
                    'title' => $parentTitle,
                ],
                'userCan' => $found
                    ? $resourceAuthorizer->capabilities(
                        Auth::user(), $found, $panel?->id,
                    )
                    : [],
            ]);
        })->where('parentId', '[0-9]+'));

        $this->route($registrar, $panel, 'resource-detail', Route::get('/{resource}/{id}', static function (string $resource, string $id, ResourceRegistry $resourceRegistry) {
            $relations = [];
            $found = $resourceRegistry->findBySlug($resource);

            if ($found) {
                $relations = array_map(fn ($relation) => $relation->toSchema(), $found->relations());
            }

            return view('fastpanel::detail-page', [
                'resource' => $resource,
                'id' => $id,
                'relations' => $relations,
                'hasInfolist' => $found && $found->getInfolist() !== null,
                'nestedParent' => null,
            ]);
        })->where('id', '[0-9]+'));

        // Prefer named panel pages, including plugin pages registered later.
        $this->route($registrar, $panel, 'resource-index', Route::get('/{resource}', static function (string $resource, ResourceRegistry $resourceRegistry, TableDataResolver $tableDataResolver, PanelRouteContextResolver $panelRouteContextResolver, ResourceAuthorizer $resourceAuthorizer) {
            $found = $resourceRegistry->findBySlug($resource);
            $panel = $panelRouteContextResolver->resolve(request());
            $initialData = null;

            if ($found && ! $found->isNested()) {
                try {
                    $initialData = $tableDataResolver->preview($found);
                } catch (\Exception) {
                    $initialData = null;
                }
            }

            return view('fastpanel::resource-page', [
                'resource' => $resource,
                'initialData' => $initialData,
                'nestedParent' => null,
                'userCan' => $found
                    ? $resourceAuthorizer->capabilities(
                        Auth::user(), $found, $panel?->id,
                    )
                    : [],
            ]);
        })->fallback());
    }

    private function route(PanelRouteRegistrar $registrar, Panel $panel, string $verb, \Illuminate\Routing\Route $route): void
    {
        $registrar->attachAccessMetadata(
            $route,
            $panel,
            $registrar->channel($panel),
            $registrar->coreOperation('views', $verb, authorizer: static fn (?object $actor): bool => $actor !== null),
        );
    }

    private function classAvailable(string $class): bool
    {
        $relativePath = str_replace('\\', DIRECTORY_SEPARATOR, str_replace('Panelume\\', '', $class)).'.php';

        return is_file(dirname(__DIR__).DIRECTORY_SEPARATOR.$relativePath) && class_exists($class);
    }
}
