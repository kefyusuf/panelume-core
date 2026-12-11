<?php

declare(strict_types=1);

namespace Panelume\Access;

use Closure;
use InvalidArgumentException;
use LogicException;

final class PanelOperationRegistry
{
    /**
     * @var array<string, array{operation: PanelOperation, publicCapable: bool, authorizer: (Closure(?object, PanelOperation): bool)|null}>
     */
    private array $operations = [];

    /** @param (Closure(?object, PanelOperation): bool)|null $authorizer */
    public function registerCore(
        string $family,
        string $verb,
        bool $publicCapable = false,
        ?Closure $authorizer = null,
    ): PanelOperation {
        return $this->register(PanelOperation::core($family, $verb), $publicCapable, $authorizer);
    }

    /** @param (Closure(?object, PanelOperation): bool)|null $authorizer */
    public function registerResource(
        string $resourceSlug,
        string $verb,
        bool $publicCapable = false,
        ?Closure $authorizer = null,
    ): PanelOperation {
        return $this->register(PanelOperation::resource($resourceSlug, $verb), $publicCapable, $authorizer);
    }

    /** @param (Closure(?object, PanelOperation): bool)|null $authorizer */
    public function registerRelation(
        string $resourceSlug,
        string $relationKey,
        string $verb,
        bool $publicCapable = false,
        ?Closure $authorizer = null,
    ): PanelOperation {
        return $this->register(
            PanelOperation::relation($resourceSlug, $relationKey, $verb),
            $publicCapable,
            $authorizer,
        );
    }

    /** @param (Closure(?object, PanelOperation): bool)|null $authorizer */
    public function registerAction(
        string $resourceSlug,
        string $actionKey,
        bool $publicCapable = false,
        ?Closure $authorizer = null,
        string $verb = 'execute',
    ): PanelOperation {
        return $this->register(
            PanelOperation::action($resourceSlug, $actionKey, $verb),
            $publicCapable,
            $authorizer,
        );
    }

    /** @param (Closure(?object, PanelOperation): bool)|null $authorizer */
    public function register(
        PanelOperation $operation,
        bool $publicCapable = false,
        ?Closure $authorizer = null,
    ): PanelOperation {
        $key = $operation->canonicalKey();

        if (isset($this->operations[$key])) {
            throw new LogicException("Panel operation [{$key}] is already registered.");
        }

        $this->operations[$key] = [
            'operation' => $operation,
            'publicCapable' => $publicCapable,
            'authorizer' => $authorizer,
        ];

        return $operation;
    }

    public function resolve(string $key): PanelOperation
    {
        PanelOperation::assertCanonicalKey($key);

        if (! isset($this->operations[$key])) {
            throw new InvalidArgumentException("Panel operation [{$key}] is not registered.");
        }

        return $this->operations[$key]['operation'];
    }

    public function isPublicCapable(PanelOperation|string $operation): bool
    {
        $registered = $this->resolve($this->keyFor($operation));

        return $this->operations[$registered->canonicalKey()]['publicCapable'];
    }

    public function resolvePublicCapable(PanelOperation|string $operation): PanelOperation
    {
        $registered = $this->resolve($this->keyFor($operation));

        if (! $this->operations[$registered->canonicalKey()]['publicCapable']) {
            throw new InvalidArgumentException("Panel operation [{$registered->canonicalKey()}] is not public-capable.");
        }

        if ($this->operations[$registered->canonicalKey()]['authorizer'] === null) {
            throw new InvalidArgumentException("Panel operation [{$registered->canonicalKey()}] requires an executable authorizer.");
        }

        return $registered;
    }

    public function authorize(?object $actor, PanelOperation|string $operation): bool
    {
        $registered = $this->resolve($this->keyFor($operation));
        $authorizer = $this->operations[$registered->canonicalKey()]['authorizer'];

        return $authorizer !== null && $authorizer($actor, $registered) === true;
    }

    /**
     * @return list<PanelOperation>
     */
    public function all(): array
    {
        return array_column($this->operations, 'operation');
    }

    private function keyFor(PanelOperation|string $operation): string
    {
        return $operation instanceof PanelOperation
            ? $operation->canonicalKey()
            : $operation;
    }
}
