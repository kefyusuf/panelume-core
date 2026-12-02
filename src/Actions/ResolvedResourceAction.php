<?php

declare(strict_types=1);

namespace Panelume\Actions;

class ResolvedResourceAction
{
    public function __construct(
        public readonly Action $action,
        public readonly string $label,
    ) {}
}
