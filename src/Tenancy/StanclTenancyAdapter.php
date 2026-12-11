<?php

declare(strict_types=1);

namespace Panelume\Tenancy;

use Illuminate\Database\Eloquent\Builder;

class StanclTenancyAdapter implements TenancyAdapter
{
    public function __construct(private string $foreignKey = 'tenant_id') {}

    public function tenantId(): ?string
    {
        if (!$this->isAvailable()) {
            return null;
        }

        return tenant()?->getTenantKey();
    }

    public function scopeQuery(Builder $query): Builder
    {
        if (!$this->isAvailable()) {
            return $query;
        }

        $id = $this->tenantId();
        if ($id === null || $id === '') {
            throw new TenantIsolationException;
        }

        return $query->where($query->getModel()->qualifyColumn($this->foreignKey), $id);
    }

    public function cacheKeySuffix(): string
    {
        $id = $this->tenantId();

        return $id !== null && $id !== '' ? ":tenant.{$id}" : '';
    }

    /** @param mixed $user */
    public function validateAccess($user): bool
    {
        if (!$this->isAvailable() || !$user) {
            return true;
        }

        $tenant = tenant();

        if (!$tenant) {
            return false;
        }

        return $user->tenants()
            ->where($tenant->getTenantKeyName(), $tenant->getTenantKey())
            ->exists();
    }

    public static function isAvailable(): bool
    {
        return class_exists('Stancl\Tenancy\Tenancy');
    }
}
