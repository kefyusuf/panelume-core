<?php

declare(strict_types=1);

namespace Panelume\State;

use Panelume\Resources\Resource;

/**
 * Derives lockAfter field rules for a record's current state (D-07).
 */
final class StateFieldRuleBuilder
{
    /**
     * @return array<string, 'prohibited'>
     */
    public static function rulesFor(Resource $resource, ?object $record): array
    {
        if ($record === null) {
            return [];
        }

        $compiled = TransitionCompiler::compile($resource);
        if ($compiled === []) {
            return [];
        }

        $attributes = method_exists($record, 'getAttributes')
            ? $record->getAttributes()
            : (array) $record;

        $rules = [];

        foreach ($compiled as $field => $block) {
            $current = $attributes[$field] ?? null;
            if ($current === null) {
                continue;
            }

            $lockedFields = $block['lockAfter'][(string) $current] ?? [];
            foreach ($lockedFields as $lockedField) {
                if ($lockedField !== '') {
                    $rules[$lockedField] = 'prohibited';
                }
            }
        }

        return $rules;
    }
}
