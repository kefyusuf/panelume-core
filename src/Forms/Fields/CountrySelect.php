<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

use InvalidArgumentException;

class CountrySelect extends Field
{
    private const ALLOWED_FLAG_MODES = ['emoji', 'svg'];

    private string $flagMode = 'emoji';

    private bool $searchable = true;

    public function flagMode(string $mode): static
    {
        if (!in_array($mode, self::ALLOWED_FLAG_MODES, true)) {
            throw new InvalidArgumentException(
                "Invalid flagMode '{$mode}'. Allowed values: ".implode(', ', self::ALLOWED_FLAG_MODES).'.'
            );
        }

        $this->flagMode = $mode;

        return $this;
    }

    public function searchable(bool $searchable = true): static
    {
        $this->searchable = $searchable;

        return $this;
    }

    protected function fieldType(): string
    {
        return 'country';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'flagMode' => $this->flagMode,
            'searchable' => $this->searchable,
        ];
    }
}
