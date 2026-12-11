<?php

declare(strict_types=1);

namespace Panelume\Panel;

use Illuminate\Http\Request;
use Panelume\Access\ExecutionContextInvariantException;
use Panelume\Access\PanelOperationRegistry;
use Panelume\Access\PanelRouteMetadata;

class PanelRouteContextResolver
{
    public function __construct(
        private ?PanelRegistry $panelRegistry = null,
        private ?PanelOperationRegistry $operations = null,
        private ?PanelApiRouteRegistrar $apiRoutes = null,
    ) {}

    public function resolveMetadata(Request $request): ?PanelRouteMetadata
    {
        /** @var mixed $route */
        $route = $request->route();
        if (! is_object($route) || ! method_exists($route, 'getAction')) {
            return null;
        }

        $action = $route->getAction();
        if (! array_key_exists(PanelRouteMetadata::ACTION_KEY, $action)) {
            return null;
        }

        if ($this->operations === null) {
            throw new ExecutionContextInvariantException('Trusted Panelume route metadata requires an operation registry.');
        }

        $metadata = PanelRouteMetadata::hydrate($action[PanelRouteMetadata::ACTION_KEY], $this->operations);
        if ($this->apiRoutes === null && PanelApiRouteRegistrar::isDynamicTemplate($metadata->operation)) {
            throw new ExecutionContextInvariantException(
                'Dynamic Panelume route metadata requires the exact API operation resolver.',
            );
        }
        $operation = $this->apiRoutes?->resolveOperation($request, $metadata->operation) ?? $metadata->operation;

        return $operation === $metadata->operation
            ? $metadata
            : new PanelRouteMetadata($metadata->panelId, $metadata->channel, $operation);
    }

    public function resolveTrusted(Request $request): ?Panel
    {
        $metadata = $this->resolveMetadata($request);
        if ($metadata === null) {
            return null;
        }

        if ($this->panelRegistry === null) {
            throw new ExecutionContextInvariantException('Trusted Panelume route metadata requires a panel registry.');
        }

        $panel = $this->panelRegistry->findById($metadata->panelId);
        if ($panel === null) {
            throw new ExecutionContextInvariantException("Trusted Panelume route metadata references unknown panel [{$metadata->panelId}].");
        }

        return $panel;
    }

    /**
     * Compatibility-only route context for non-security consumers.
     * Access middleware uses resolveMetadata() and exact panel IDs instead.
     */
    public function resolve(Request $request): ?Panel
    {
        if ($this->panelRegistry === null) {
            return null;
        }

        /** @var mixed $route */
        $route = $request->route();
        if (! is_object($route) || ! method_exists($route, 'getPrefix')) {
            return null;
        }

        $routePrefix = trim((string) $route->getPrefix(), '/');
        if ($routePrefix === '') {
            return null;
        }

        return $this->panelRegistry->findByPrefixOrId($routePrefix);
    }
}
