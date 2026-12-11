<?php

declare(strict_types=1);

namespace Panelume\Resources;

use LogicException;
use Panelume\Access\PanelOperation;
use Panelume\Actions\Action;
use Panelume\Relations\RelationManager;
use Panelume\State\TransitionCompiler;
use Panelume\Support\Relation;

class ResourceRegistry
{
    private array $resources = [];

    private array $listeners = [];

    /** @var array<string, array<string, true>> */
    private array $relationIdentities = [];

    /** @var array<string, array<string, true>> */
    private array $actionIdentities = [];

    /** @var array<string, array<string, mixed>> */
    private array $compiledStates = [];

    public function onRegister(callable $callback): void
    {
        $this->listeners[] = $callback;
    }

    public function register(Resource $resource): void
    {
        $slug = $resource->slug();
        PanelOperation::resource($slug, 'index');
        $relations = $this->captureRelationIdentities($resource, $slug);
        $actions = $this->captureActionIdentities($resource, $slug);
        $states = TransitionCompiler::compile($resource);

        $this->resources[$slug] = $resource;
        $this->relationIdentities[$slug] = $relations;
        $this->actionIdentities[$slug] = $actions;
        $this->compiledStates[$slug] = $states;

        foreach ($this->listeners as $listener) {
            $listener($resource);
        }
    }

    public function findBySlug(string $slug): ?Resource
    {
        return $this->resources[$slug] ?? null;
    }

    public function findByModel(string $class): ?Resource
    {
        foreach ($this->resources as $resource) {
            if ($resource->model() === $class) {
                return $resource;
            }
        }

        return null;
    }

    public function all(): array
    {
        return array_values($this->resources);
    }

    public function hasRelationIdentity(string $resourceSlug, string $relationKey): bool
    {
        return isset($this->relationIdentities[$resourceSlug][$relationKey]);
    }

    public function hasActionIdentity(string $resourceSlug, string $actionKey): bool
    {
        return isset($this->actionIdentities[$resourceSlug][$actionKey]);
    }

    /** @return array<string, mixed>|null */
    public function compiledStates(string $resourceSlug): ?array
    {
        return $this->compiledStates[$resourceSlug] ?? null;
    }

    /** @return array<string, true> */
    private function captureRelationIdentities(Resource $resource, string $slug): array
    {
        $identities = [];
        foreach ($resource->relations() as $relation) {
            $key = match (true) {
                $relation instanceof Relation => $relation->name(),
                $relation instanceof RelationManager => $relation->slug,
                default => throw new LogicException("Resource [{$slug}] declared an invalid relation identity."),
            };
            PanelOperation::relation($slug, $key, 'index');
            if (isset($identities[$key])) {
                throw new LogicException("Resource [{$slug}] declared duplicate relation [{$key}].");
            }
            $identities[$key] = true;
        }

        return $identities;
    }

    /** @return array<string, true> */
    private function captureActionIdentities(Resource $resource, string $slug): array
    {
        $identities = [];
        foreach ($resource->actions() as $action) {
            if (! $action instanceof Action) {
                throw new LogicException("Resource [{$slug}] declared an invalid action identity.");
            }
            $key = $action->getName();
            PanelOperation::action($slug, $key);
            PanelOperation::action($slug, $key, 'prepare');
            if (isset($identities[$key])) {
                throw new LogicException("Resource [{$slug}] declared duplicate action [{$key}].");
            }
            $identities[$key] = true;
        }

        return $identities;
    }
}
