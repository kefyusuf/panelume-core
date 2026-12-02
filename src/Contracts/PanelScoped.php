<?php

declare(strict_types=1);

namespace Panelume\Contracts;

/**
 * Marker for contributions that only apply to an allowlist of panels (B3).
 * Return null from the *Panels() methods to apply to all panels.
 */
interface PanelScoped
{
    /**
     * @return list<string>|null
     */
    public function panels(): ?array;
}
