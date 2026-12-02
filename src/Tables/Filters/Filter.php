<?php

declare(strict_types=1);

namespace Panelume\Tables\Filters;

use Illuminate\Database\Eloquent\Builder;

abstract class Filter
{
    protected string $name;

    protected string $label;

    protected bool $visible = true;

    protected mixed $default = null;

    protected string $operator = '=';

    final public function __construct(string $name)
    {
        $this->name = $name;
        $this->label = $name;
    }

    public static function make(string $name): static
    {
        return new static($name);
    }

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function visible(bool $visible = true): static
    {
        $this->visible = $visible;

        return $this;
    }

    public function defaultValue(mixed $default): static
    {
        $this->default = $default;

        return $this;
    }

    public function operator(string $operator): static
    {
        $this->operator = $operator;

        return $this;
    }

    protected function baseSchema(): array
    {
        return [
            'name' => $this->name,
            'type' => $this->type(),
            'label' => $this->label,
            'visible' => $this->visible,
            'default' => $this->default,
            'operator' => $this->operator,
        ];
    }

    public function name(): string
    {
        return $this->name;
    }

    protected function applyOperator(Builder $query, mixed $value): Builder
    {
        if ($this->operator === 'like') {
            $query->where($this->name, 'like', "%{$value}%");

            return $query;
        }

        if ($this->operator === 'in') {
            $values = is_array($value) ? $value : explode(',', (string) $value);

            $query->whereIn($this->name, $values);

            return $query;
        }

        $query->where($this->name, $this->operator, $value);

        return $query;
    }

    abstract protected function type(): string;

    abstract public function toSchema(): array;

    abstract public function apply(Builder $query, mixed $value): Builder;
}
