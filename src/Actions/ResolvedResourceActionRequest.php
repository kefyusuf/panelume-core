<?php

declare(strict_types=1);

namespace Panelume\Actions;

use Illuminate\Database\Eloquent\Model;
use Panelume\Resources\Resource;

class ResolvedResourceActionRequest
{
    public function __construct(
        public readonly Resource $resource,
        public readonly Model $record,
        public readonly string $actionName,
        public readonly Action $action,
        public readonly string $label,
    ) {}
}
