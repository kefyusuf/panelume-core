<?php

declare(strict_types=1);

namespace Panelume\Infolists\Entries;

class SeparatorEntry extends Entry
{
    private bool $labeled = false;

    public function labeled(bool $labeled = true): static
    {
        $this->labeled = $labeled;

        return $this;
    }

    protected function type(): string
    {
        return 'separator';
    }

    public function toSchema(): array
    {
        $schema = parent::toSchema();
        if (empty($schema)) {
            return $schema;
        }

        $schema['labeled'] = $this->labeled;

        return $schema;
    }
}
