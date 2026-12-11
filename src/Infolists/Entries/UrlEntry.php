<?php

declare(strict_types=1);

namespace Panelume\Infolists\Entries;

class UrlEntry extends Entry
{
    private ?string $url = null;

    private bool $openInNewTab = false;

    private ?string $labelAttribute = null;

    public function url(?string $url): static
    {
        $this->url = $url;

        return $this;
    }

    public function openInNewTab(bool $open = true): static
    {
        $this->openInNewTab = $open;

        return $this;
    }

    public function labelAttribute(?string $attribute): static
    {
        $this->labelAttribute = $attribute;

        return $this;
    }

    protected function type(): string
    {
        return 'url';
    }

    public function toSchema(): array
    {
        $schema = parent::toSchema();
        if (empty($schema)) {
            return $schema;
        }

        $schema['url'] = $this->url;
        $schema['openInNewTab'] = $this->openInNewTab;
        $schema['labelAttribute'] = $this->labelAttribute;

        return $schema;
    }
}
