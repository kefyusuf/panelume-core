<?php

declare(strict_types=1);

namespace Panelume\Access;

use Panelume\Panel\Panel;

interface PanelAccessPolicy
{
    public function allows(object $actor, Panel $panel): bool;
}
