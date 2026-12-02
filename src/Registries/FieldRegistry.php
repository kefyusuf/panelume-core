<?php

declare(strict_types=1);

namespace Panelume\Registries;

/**
 * DI type token for the field type catalog. Behaviour lives on Registry
 * (including registerDefault). Distinct classes keep container bindings and
 * console inspection separated without a shallow per-type interface.
 */
class FieldRegistry extends Registry {}
