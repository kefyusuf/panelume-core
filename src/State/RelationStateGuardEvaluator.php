<?php

declare(strict_types=1);

namespace Panelume\State;

/**
 * Pure relation state-guard evaluator (D-08).
 * Verb-sensitive: store/update guarded; destroy unguarded in Phase 2.
 */
final class RelationStateGuardEvaluator
{
    /**
     * @param  array<string, mixed>|null  $guardDeclaration
     * @param  array<string, mixed>  $parentAttributes
     */
    public static function evaluate(
        ?array $guardDeclaration,
        array $parentAttributes,
        string $verb,
    ): RelationStateGuardEvaluation {
        if ($guardDeclaration === null || $guardDeclaration === []) {
            return RelationStateGuardEvaluation::makeAllowed([]);
        }

        if (! in_array($verb, ['store', 'update'], true)) {
            return RelationStateGuardEvaluation::makeAllowed([]);
        }

        $blockedWhen = $guardDeclaration['blockedWhen'] ?? [];
        if (! is_array($blockedWhen) || $blockedWhen === []) {
            return RelationStateGuardEvaluation::makeAllowed([]);
        }

        $current = [];
        $blocked = false;

        foreach ($blockedWhen as $field => $states) {
            if (! is_string($field) || ! is_array($states)) {
                continue;
            }

            $value = $parentAttributes[$field] ?? null;
            $current[$field] = $value;

            if ($value !== null && in_array((string) $value, array_map('strval', $states), true)) {
                $blocked = true;
            }
        }

        return $blocked
            ? RelationStateGuardEvaluation::makeBlocked($current)
            : RelationStateGuardEvaluation::makeAllowed($current);
    }
}
