<?php

declare(strict_types=1);

namespace Panelume\Tenancy;

use Illuminate\Database\Eloquent\Builder;

interface TenancyAdapter
{
    public function tenantId(): ?string;

    public function scopeQuery(Builder $query): Builder;

    public function cacheKeySuffix(): string;

    /** @param mixed $user */
    public function validateAccess($user): bool;
}
