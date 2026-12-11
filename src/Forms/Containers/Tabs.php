<?php

declare(strict_types=1);

namespace Panelume\Forms\Containers;

use Panelume\Schema\Contracts\Schemaable;

class Tabs implements Schemaable
{
    private array $tabs = [];

    private bool $contained = false;

    private ?int $activeTab = null;

    public static function make(): static
    {
        return new static;
    }

    public function tabs(Tab ...$tabs): static
    {
        $this->tabs = array_values($tabs);

        return $this;
    }

    public function addTab(Tab $tab): static
    {
        $this->tabs[] = $tab;

        return $this;
    }

    public function contained(bool $contained = true): static
    {
        $this->contained = $contained;

        return $this;
    }

    public function activeTab(int $tab): static
    {
        $this->activeTab = $tab;

        return $this;
    }

    /** @return list<Tab> */
    public function getTabs(): array
    {
        return $this->tabs;
    }

    public function toSchema(): array
    {
        return [
            'type' => 'tabs',
            'contained' => $this->contained,
            'activeTab' => $this->activeTab,
            'tabs' => array_map(fn (Tab $tab) => $tab->toSchema(), $this->tabs),
        ];
    }
}
