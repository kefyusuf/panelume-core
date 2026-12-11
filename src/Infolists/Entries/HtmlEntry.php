<?php

declare(strict_types=1);

namespace Panelume\Infolists\Entries;

class HtmlEntry extends Entry
{
    private bool $sanitize = true;

    public function sanitize(bool $sanitize = true): static
    {
        $this->sanitize = $sanitize;

        return $this;
    }

    protected function type(): string
    {
        return 'html';
    }

    public function toSchema(): array
    {
        $schema = parent::toSchema();
        if (empty($schema)) {
            return $schema;
        }

        $schema['sanitize'] = $this->sanitize;

        return $schema;
    }
}
