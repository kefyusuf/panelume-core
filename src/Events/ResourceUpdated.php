<?php

declare(strict_types=1);

namespace Panelume\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Panelume\Resources\Resource;

class ResourceUpdated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Resource $resource,
        public Model $record,
        public array $original,
        public array $changes,
    ) {}
}
