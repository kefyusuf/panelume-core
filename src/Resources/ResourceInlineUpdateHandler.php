<?php

declare(strict_types=1);

namespace Panelume\Resources;

use Illuminate\Database\Eloquent\Model;

/**
 * Compatibility adapter over ResourceOperations.
 * Prefer ResourceOperations for new call sites.
 */
class ResourceInlineUpdateHandler
{
    private ResourceOperations $operations;

    public function __construct(
        ?ResourceInlineFieldRuleBuilder $resourceInlineFieldRuleBuilder = null,
        ?ResourceOperations $operations = null,
    ) {
        $this->operations = $operations ?? new ResourceOperations(inlineRules: $resourceInlineFieldRuleBuilder);
    }

    public function update(Resource $resource, Model $record, mixed $field, mixed $value, ?string $expectedVersion = null): Model
    {
        return $this->operations->updateField($resource, $record, $field, $value, $expectedVersion);
    }
}
