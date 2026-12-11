<?php

declare(strict_types=1);

namespace Panelume\Registries;

abstract class Registry
{
    /**
     * @var array<string, class-string>
     */
    protected array $types = [];

    /**
     * @param  class-string  $className
     */
    public function register(string $type, string $className): void
    {
        $this->types[$type] = $className;
    }

    /**
     * Bind a default without clobbering an explicit registration
     * (plugin / app overrides win over core defaults).
     *
     * @param  class-string  $className
     */
    public function registerDefault(string $type, string $className): void
    {
        if (! isset($this->types[$type])) {
            $this->types[$type] = $className;
        }
    }

    /**
     * @return class-string|null
     */
    public function resolve(string $type): ?string
    {
        return $this->types[$type] ?? null;
    }

    public function has(string $type): bool
    {
        return isset($this->types[$type]);
    }

    /**
     * @return array<string, class-string>
     */
    public function all(): array
    {
        return $this->types;
    }

    public function unregister(string $type): void
    {
        unset($this->types[$type]);
    }

    public function clear(): void
    {
        $this->types = [];
    }
}
