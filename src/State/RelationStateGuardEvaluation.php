<?php

declare(strict_types=1);

namespace Panelume\State;

/**
 * Typed result of RelationStateGuardEvaluation.
 */
final readonly class RelationStateGuardEvaluation
{
    /**
     * @param  array<string, mixed>  $state
     */
    private function __construct(
        private bool $isBlocked,
        private array $state,
    ) {}

    /** @param array<string, mixed> $current */
    public static function makeAllowed(array $current): self
    {
        return new self(false, $current);
    }

    /** @param array<string, mixed> $current */
    public static function makeBlocked(array $current): self
    {
        return new self(true, $current);
    }

    public function blocked(): bool
    {
        return $this->isBlocked;
    }

    /** @return array<string, mixed> */
    public function current(): array
    {
        return $this->state;
    }
}
