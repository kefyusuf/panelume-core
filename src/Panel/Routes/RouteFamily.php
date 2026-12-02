<?php

declare(strict_types=1);

namespace Panelume\Panel\Routes;

use Panelume\Panel\Panel;
use Panelume\Panel\PanelApiRouteRegistrar;
use Panelume\Panel\PanelRouteRegistrar;

/**
 * One capability domain of the panel HTTP surface.
 *
 * Families register in a fixed order (see PanelApiRouteRegistrar::register)
 * so literal paths keep precedence over parameterized ones.
 */
interface RouteFamily
{
    /** Register Operation authorization templates used by this domain. */
    public function prime(PanelApiRouteRegistrar $api): void;

    /** Attach HTTP routes for this domain. */
    public function register(PanelApiRouteRegistrar $api, Panel $panel, PanelRouteRegistrar $registrar): void;
}
