<?php

declare(strict_types=1);

namespace Panelume\Contracts;

use Illuminate\Database\Eloquent\Builder;

interface ProvidesQuery
{
    public function modifyQuery(Builder $query, string $resourceSlug): Builder;

    /** @return list<string>|null */
    public function queryPanels(): ?array;
}
