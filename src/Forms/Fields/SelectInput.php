<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

use Closure;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class SelectInput extends Field
{
    private array $options = [];

    /** @var list<string> */
    private array $dependencies = [];

    /** @var (Closure(array<string, scalar|null>, ?Model): array<int|string, string>)|null */
    private ?Closure $resolveDependentOptions = null;

    /** @param array<array-key, mixed> $fields */
    public function dependsOn(array $fields, Closure $options): static
    {
        if ($fields === [] || count($fields) > 32) {
            throw new InvalidArgumentException('A dependent select requires between 1 and 32 source fields.');
        }

        foreach ($fields as $field) {
            if (! is_string($field) || $field === '' || strlen($field) > 128 || $field === $this->name) {
                throw new InvalidArgumentException('Invalid dependent select source field.');
            }
        }

        $this->dependencies = array_values(array_unique($fields));
        $this->resolveDependentOptions = $options;

        return $this;
    }

    /** @return list<string> */
    public function dependencies(): array
    {
        return $this->dependencies;
    }

    /** @param array<string, scalar|null> $values */
    public function resolveOptions(array $values, ?Model $record): array
    {
        return $this->resolveDependentOptions === null ? $this->options : ($this->resolveDependentOptions)($values, $record);
    }

    public function options(array $options): static
    {
        $this->options = $options;

        return $this;
    }

    protected function fieldType(): string
    {
        return 'select';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'options' => $this->dependencies !== [] && $this->options === [] ? (object) [] : $this->options,
            ...($this->dependencies === [] ? [] : ['dependsOn' => $this->dependencies]),
        ];
    }
}
