<?php

declare(strict_types=1);

namespace Panelume\State;

/**
 * Typed result of TransitionEvaluator — same shape family as
 * ResolvedResourceConflictCheck (statusCode 200 allowed / 409 conflict).
 */
final readonly class TransitionEvaluation
{
    private function __construct(
        private bool $isAllowed,
        private ?string $field,
        private ?string $value,
        private ?string $from,
    ) {}

    public static function makeAllowed(?string $field, ?string $currentValue): self
    {
        return new self(true, $field, $currentValue, null);
    }

    public static function makeConflict(
        string $field,
        string $currentValue,
        string $expectedFrom,
    ): self {
        return new self(false, $field, $currentValue, $expectedFrom);
    }

    public function allowed(): bool
    {
        return $this->isAllowed;
    }

    public function conflict(): bool
    {
        return ! $this->isAllowed;
    }

    public function currentField(): ?string
    {
        return $this->field;
    }

    public function currentValue(): ?string
    {
        return $this->value;
    }

    public function expectedFrom(): ?string
    {
        return $this->from;
    }

    public function statusCode(): int
    {
        return $this->isAllowed ? 200 : 409;
    }
}
