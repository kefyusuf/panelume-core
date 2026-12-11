<?php

declare(strict_types=1);

namespace Panelume\Panel;

use Illuminate\Routing\Events\RouteMatched;
use InvalidArgumentException;
use Panelume\Access\PanelRouteInventoryValidator;

class PanelBootstrapper
{
    private bool $booted = false;

    public function __construct(
        private PanelRegistry $registry,
        private PanelRouteRegistrar $routeRegistrar,
        private ?PanelRouteInventoryValidator $inventoryValidator = null,
        private ?PanelFactory $panelFactory = null,
    ) {}

    public function boot(): void
    {
        $firstBoot = ! $this->booted;
        $this->booted = true;
        $this->buildRegistry();
        foreach ($this->registry->all() as $panel) {
            $this->routeRegistrar->primePanelOperations($panel);
        }
        $this->validatePublicOperations();
        $validator = $this->inventoryValidator ?? app(PanelRouteInventoryValidator::class);
        $validator->validateRegistry($this->registry);
        if ($this->routesAreCached()) {
            if ($firstBoot) {
                app('events')->listen(RouteMatched::class, function (RouteMatched $event) use ($validator): void {
                    $validator->validateMatchedRoute(
                        $event->route,
                        $this->registry,
                        $this->routeRegistrar->operationRegistry(),
                    );
                });
            }

            return;
        }

        $router = app('router');
        $authoritativeRegistry = $this->registry === app(PanelRegistry::class);

        $existingRouteIds = [];

        if (! $authoritativeRegistry) {
            foreach ($router->getRoutes()->getRoutes() as $route) {
                $existingRouteIds[spl_object_id($route)] = true;
            }
        }

        if (! $authoritativeRegistry || $firstBoot) {
            foreach ($this->registry->all() as $panel) {
                $this->routeRegistrar->register($panel);
            }
        }

        $routes = $router->getRoutes();

        if (! $authoritativeRegistry) {
            $routes = array_filter(
                $routes->getRoutes(),
                static fn ($route): bool => ! isset($existingRouteIds[spl_object_id($route)]),
            );
        }

        $validator->validateTaggedRoutes(
            $routes,
            $this->registry,
            $this->routeRegistrar->operationRegistry(),
        );
    }

    private function routesAreCached(): bool
    {
        if (app()->routesAreCached()) {
            return true;
        }

        $cachePath = $_ENV['APP_ROUTES_CACHE']
            ?? $_SERVER['APP_ROUTES_CACHE']
            ?? getenv('APP_ROUTES_CACHE');

        return is_string($cachePath) && $cachePath !== '' && is_file($cachePath);
    }

    private function buildRegistry(): void
    {
        $factory = $this->panelFactory ?? app(PanelFactory::class);

        foreach ($factory->fromApplicationConfig() as $panel) {
            $this->registry->register($panel);
        }
    }

    private function validatePublicOperations(): void
    {
        $operations = $this->routeRegistrar->operationRegistry();

        foreach ($this->registry->all() as $panel) {
            foreach ($panel->publicOperations() as $operation) {
                try {
                    $operations->resolvePublicCapable($operation);
                } catch (InvalidArgumentException $exception) {
                    throw new PanelConfigurationException(
                        "Panel [{$panel->id}] public operation [{$operation}] failed validation: {$exception->getMessage()}",
                        previous: $exception,
                    );
                }
            }
        }
    }
}
