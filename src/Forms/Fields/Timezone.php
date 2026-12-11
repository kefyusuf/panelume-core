<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

class Timezone extends Field
{
    private bool $searchable = true;

    private bool $allTimezones = false;

    public function searchable(bool $searchable = true): static
    {
        $this->searchable = $searchable;

        return $this;
    }

    public function allTimezones(bool $all = true): static
    {
        $this->allTimezones = $all;

        return $this;
    }

    protected function fieldType(): string
    {
        return 'timezone';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'searchable' => $this->searchable,
            'allTimezones' => $this->allTimezones,
        ];
    }
}
