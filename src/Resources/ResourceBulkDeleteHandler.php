<?php

declare(strict_types=1);

namespace Panelume\Resources;

use Panelume\Tenancy\TenantQueryScope;

/**
 * Compatibility adapter over ResourceOperations.
 * Prefer ResourceOperations for new call sites.
 */
class ResourceBulkDeleteHandler
{
    private ResourceOperations $operations;

    public function __construct(TenantQueryScope|ResourceOperations|null $scopeOrOperations = null)
    {
        $this->operations = match (true) {
            $scopeOrOperations instanceof ResourceOperations => $scopeOrOperations,
            $scopeOrOperations instanceof TenantQueryScope => new ResourceOperations(tenantScope: $scopeOrOperations),
            default => new ResourceOperations,
        };
    }

    public function handle(Resource $resource, mixed $ids): ResolvedResourceBulkDelete
    {
        return $this->operations->bulkDelete($resource, $ids);
    }
}
