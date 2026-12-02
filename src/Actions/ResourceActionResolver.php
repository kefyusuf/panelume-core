<?php

declare(strict_types=1);

namespace Panelume\Actions;

use Panelume\Plugins\PluginRegistry;
use Panelume\Resources\Resource;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ResourceActionResolver
{
    public function __construct(private ?PluginRegistry $pluginRegistry = null)
    {
        $this->pluginRegistry ??= app(PluginRegistry::class);
    }

    public function resolve(Resource $resource, string $name): ResolvedResourceAction
    {
        $action = $this->find($resource, $name);

        if (!$action) {
            throw new NotFoundHttpException("Action [{$name}] not found.");
        }

        $actionSchema = $action->toSchema();
        $actionSchemas = $this->pluginRegistry->applyActionHooks([$actionSchema], $resource->slug());
        $actionSchema = $actionSchemas[0];

        if (!($actionSchema['authorized'] ?? true)) {
            throw new HttpException(403, $actionSchema['reason'] ?? 'Unauthorized action.');
        }

        return new ResolvedResourceAction(
            $action,
            $actionSchema['label'] ?? $name,
        );
    }

    private function find(Resource $resource, string $name): ?Action
    {
        foreach ($resource->actions() as $action) {
            if ($action->getName() === $name) {
                return $action;
            }
        }

        return null;
    }
}
