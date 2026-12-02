<?php

declare(strict_types=1);

namespace Panelume\Resources;

use Illuminate\Database\Eloquent\Model;

class ResolvedResourceRecordRequest
{
    public function __construct(
        public readonly Resource $resource,
        public readonly Model $record,
    ) {}
}
