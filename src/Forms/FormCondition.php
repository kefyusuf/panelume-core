<?php

declare(strict_types=1);

namespace Panelume\Forms;

final readonly class FormCondition
{
    private function __construct(private array $definition) {}

    public static function where(string $field, string $operator, mixed $value = null): self
    {
        return new self(['field' => $field, 'operator' => $operator, 'value' => $value]);
    }

    public static function all(self $first, self ...$others): self
    {
        return new self(['all' => array_map(fn (self $condition): array => $condition->toSchema(), [$first, ...$others])]);
    }

    public static function any(self $first, self ...$others): self
    {
        return new self(['any' => array_map(fn (self $condition): array => $condition->toSchema(), [$first, ...$others])]);
    }

    public function toSchema(): array
    {
        return $this->definition;
    }
}
