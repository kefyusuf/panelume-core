<?php

declare(strict_types=1);

namespace Panelume\Resources;

use Panelume\Panel\Panel;
use Panelume\Tenancy\TenantQueryScope;

class RelatedResourceSearchHandler
{
    private TenantQueryScope $tenantScope;

    public function __construct(
        private ResourceRequestResolver $resourceRequestResolver,
        ?TenantQueryScope $tenantScope = null,
    ) {
        $this->tenantScope = $tenantScope ?? app(TenantQueryScope::class);
    }

    /**
     * @return array<int, array{id: mixed, label: mixed}>
     */
    public function search(string $resource, string $search, ?Panel $panel = null): array
    {
        $found = $this->resourceRequestResolver->findResource($resource);

        if (! $found || ($panel !== null && ! $panel->hasResource($found))) {
            return [];
        }

        $displayField = $this->displayField($found);
        $modelClass = $found->model();

        $records = $this->tenantScope->apply($found, $modelClass::query())
            ->where($displayField, 'like', "%{$search}%")
            ->limit(20)
            ->get([$displayField, 'id']);

        $options = [];
        foreach ($records as $record) {
            $options[] = [
                'id' => $record->getAttribute('id'),
                'label' => $record->getAttribute($displayField),
            ];
        }

        return $options;
    }

    private function displayField(Resource $resource): string
    {
        $columns = $resource->getTable()->toSchema()['columns'] ?? [];

        return $columns[0]['name'] ?? 'id';
    }
}
