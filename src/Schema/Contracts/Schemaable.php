<?php

declare(strict_types=1);

namespace Panelume\Schema\Contracts;

interface Schemaable
{
    public function toSchema(): array;
}
