<?php

declare(strict_types=1);

namespace Panelume\Contracts;

interface HasRelationManagers
{
    public function relations(): array;
}
