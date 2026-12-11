<?php

declare(strict_types=1);

namespace Panelume\Resources;

use Illuminate\Database\Eloquent\Model;

/**
 * Compatibility adapter over ResourceOperations.
 * Prefer ResourceOperations for new call sites.
 *
 * @deprecated See docs/adr/ADR-0005-canonical-seams.md.
 */
class ResourceWriteHandler
{
    private ResourceOperations $operations;

    public function __construct(
        ?ResourceInputRulesBuilder $resourceInputRulesBuilder = null,
        ?ResourceOperations $operations = null,
    ) {
        $this->operations = $operations ?? new ResourceOperations($resourceInputRulesBuilder);
    }

    public function create(Resource $resource, array $data, ?NestedResourceContext $parentContext = null): Model
    {
        return $this->operations->create($resource, $data, $parentContext);
    }

    public function update(
        Resource $resource,
        Model $record,
        array $data,
        ?NestedResourceContext $parentContext = null,
    ): Model {
        return $this->operations->update($resource, $record, $data, $parentContext);
    }

    public function delete(Resource $resource, Model $record): void
    {
        $this->operations->delete($resource, $record);
    }
}
