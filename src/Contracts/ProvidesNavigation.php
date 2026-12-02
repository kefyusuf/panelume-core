<?php

declare(strict_types=1);

namespace Panelume\Contracts;

interface ProvidesNavigation
{
    /** @return list<array<string, mixed>> */
    public function navigationItems(): array;

    /** @return list<string>|null */
    public function navigationPanels(): ?array;
}
