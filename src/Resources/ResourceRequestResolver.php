<?php

declare(strict_types=1);

namespace Panelume\Resources;

use Illuminate\Database\Eloquent\Model;
use Panelume\Tenancy\NullTenancyAdapter;
use Panelume\Tenancy\TenantQueryScope;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ResourceRequestResolver
{
    private TenantQueryScope $tenantScope;

    public function __construct(
        private ResourceRegistry $registry,
        ?TenantQueryScope $tenantScope = null,
    ) {
        $this->tenantScope = $tenantScope ?? new TenantQueryScope(new NullTenancyAdapter);
    }

    public function findResource(string $slug): ?Resource
    {
        return $this->registry->findBySlug($slug);
    }

    public function resolveResource(string $slug): Resource
    {
        $resource = $this->findResource($slug);

        if (!$resource) {
            throw new NotFoundHttpException("Resource [{$slug}] not found.");
        }

        return $resource;
    }

    public function resolveRecord(Resource $resource, int|string $id): Model
    {
        $modelClass = $resource->model();
        $query = $this->tenantScope->apply($resource, $modelClass::query());
        $record = StrictRecordIdList::isValid($query->getModel(), $id) ? $query->find($id) : null;

        if (!$record) {
            throw new NotFoundHttpException("Record [{$id}] not found.");
        }

        return $record;
    }
}
