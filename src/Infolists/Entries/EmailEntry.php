<?php

declare(strict_types=1);

namespace Panelume\Infolists\Entries;

class EmailEntry extends Entry
{
    private bool $mailto = true;

    private ?string $displayLabel = null;

    public function mailto(bool $mailto = true): static
    {
        $this->mailto = $mailto;

        return $this;
    }

    public function displayLabel(?string $label): static
    {
        $this->displayLabel = $label;

        return $this;
    }

    protected function type(): string
    {
        return 'email';
    }

    public function toSchema(): array
    {
        $schema = parent::toSchema();
        if (empty($schema)) {
            return $schema;
        }

        $schema['mailto'] = $this->mailto;
        $schema['displayLabel'] = $this->displayLabel;

        return $schema;
    }
}
