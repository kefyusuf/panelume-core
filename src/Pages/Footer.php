<?php

declare(strict_types=1);

namespace Panelume\Pages;

class Footer
{
    private array $actions = [];

    public function actions(array $actions): self
    {
        $this->actions = $actions;

        return $this;
    }

    public function getActions(): array
    {
        return $this->actions;
    }
}
