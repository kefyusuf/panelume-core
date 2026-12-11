<?php

declare(strict_types=1);

namespace Panelume\Tenancy;

use Panelume\Resources\Resource;

/**
 * Pure tenancy entry decisions (D-C, D-D).
 * Does not load records; callers must invoke before lookup.
 */
final class TenantGuard
{
    public function __construct(
        private TenancyAdapter $adapter,
        private bool $tenancyRequired = false,
    ) {}

    public function tenancyRequired(): bool
    {
        return $this->tenancyRequired;
    }

    public function assertResourceAllowed(Resource $resource): void
    {
        if (! $this->tenancyRequired) {
            return;
        }

        if (! $resource->tenantAware()) {
            throw new TenantIsolationException(
                "Resource [{$resource->slug()}] is not tenant-aware on a tenant-required panel."
            );
        }
    }

    public function requireTenantId(): ?string
    {
        $tenantId = $this->adapter->tenantId();

        if ($this->tenancyRequired && $tenantId === null) {
            throw new TenantIsolationException('Tenant context is required for this operation.');
        }

        return $tenantId;
    }
}
