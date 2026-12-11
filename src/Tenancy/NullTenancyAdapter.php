<?php

declare(strict_types=1);

namespace Panelume\Tenancy;

use Illuminate\Database\Eloquent\Builder;

class NullTenancyAdapter implements TenancyAdapter
{
    public function tenantId(): ?string
    {
        return null;
    }

    public function scopeQuery(Builder $query): Builder
    {
        return $query;
    }

    public function cacheKeySuffix(): string
    {
        return '';
    }

    /** @param mixed $user */
    public function validateAccess($user): bool
    {
        return true;
    }
}
