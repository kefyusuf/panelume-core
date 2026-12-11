<?php

declare(strict_types=1);

namespace Panelume\Access;

use Illuminate\Routing\Route;
use InvalidArgumentException;
use Panelume\Http\Middleware\ApplyPanelAuth;
use Panelume\Http\Middleware\UsePanelAuthGuard;
use Panelume\Panel\PanelRegistry;

final class PanelRouteInventoryValidator
{
    public function __construct(private ?AuthenticationEntryRegistry $authenticationEntries = null) {}

    public function validateRoute(
        Route $route,
        PanelRegistry $panels,
        PanelOperationRegistry $operations,
    ): PanelRouteMetadata {
        return $this->validateMetadata(
            $route->getAction(PanelRouteMetadata::ACTION_KEY),
            $panels,
            $operations,
        );
    }

    public function validateMetadata(
        mixed $metadata,
        PanelRegistry $panels,
        PanelOperationRegistry $operations,
    ): PanelRouteMetadata {
        $hydrated = PanelRouteMetadata::hydrate($metadata, $operations);

        $panel = $panels->findById($hydrated->panelId);

        if ($panel === null) {
            throw new InvalidArgumentException(
                "Panelume route metadata references unknown panel [{$hydrated->panelId}].",
            );
        }

        if (! array_key_exists($hydrated->channel->value, $panel->channelGuards())) {
            throw new InvalidArgumentException(
                "Panelume route metadata references undeclared channel [{$hydrated->channel->value}] for panel [{$hydrated->panelId}].",
            );
        }

        return $hydrated;
    }

    public function validateRegistry(PanelRegistry $panels): void
    {
        $ids = [];
        $prefixes = [];

        foreach ($panels->all() as $panel) {
            $prefix = trim($panel->prefix, '/');

            if (isset($ids[$panel->id]) || isset($prefixes[$prefix])) {
                throw new InvalidArgumentException('Panel registry contains duplicate identities.');
            }

            $ids[$panel->id] = true;
            $prefixes[$prefix] = true;
        }
    }

    public function validateTaggedRoutes(
        iterable $routes,
        PanelRegistry $panels,
        PanelOperationRegistry $operations,
    ): void {
        foreach ($routes as $route) {
            $this->validateMatchedRoute($route, $panels, $operations);
        }
    }

    public function validateMatchedRoute(
        Route $route,
        PanelRegistry $panels,
        PanelOperationRegistry $operations,
    ): void {
        if (! array_key_exists(PanelRouteMetadata::ACTION_KEY, $route->getAction())) {
            if ($this->belongsToManagedNamespace($route, $panels)) {
                throw new InvalidArgumentException(
                    "Unmanaged route [{$route->uri()}] cannot enter a Panelume managed namespace.",
                );
            }

            return;
        }

        $metadata = $this->validateRoute($route, $panels, $operations);
        $entryMarker = $route->getAction(PanelRouteMetadata::ENTRY_ACTION_KEY);
        $authenticationEntry = $entryMarker === true;

        if ($authenticationEntry) {
            $entryGuardCount = count(array_filter(
                $route->gatherMiddleware(),
                static fn (mixed $middleware): bool => $middleware === UsePanelAuthGuard::class,
            ));
            $accessCount = count(array_filter(
                $route->gatherMiddleware(),
                static fn (mixed $middleware): bool => $middleware === ApplyPanelAuth::class,
            ));

            if ($entryGuardCount !== 1 || $accessCount !== 0) {
                throw new InvalidArgumentException(
                    "Authentication entry route [{$route->uri()}] has an invalid entry contract.",
                );
            }

            $panel = $panels->findById($metadata->panelId);
            if ($panel === null) {
                throw new InvalidArgumentException("Authentication entry route [{$route->uri()}] references an unknown panel.");
            }
            ($this->authenticationEntries ?? app(AuthenticationEntryRegistry::class))->validate($route, $panel, $metadata);
        } else {
            $count = count(array_filter(
                $route->gatherMiddleware(),
                static fn (mixed $middleware): bool => $middleware === ApplyPanelAuth::class,
            ));
            if ($entryMarker !== null || $count !== 1) {
                throw new InvalidArgumentException(
                    "Protected Panelume route [{$route->uri()}] requires exactly one panel access middleware.",
                );
            }
        }
    }

    private function belongsToManagedNamespace(Route $route, PanelRegistry $panels): bool
    {
        $uri = trim($route->uri(), '/');

        foreach ($panels->all() as $panel) {
            $prefix = trim($panel->prefix, '/');
            if ($uri === $prefix || str_starts_with($uri, $prefix.'/')) {
                return true;
            }
        }

        return false;
    }
}
