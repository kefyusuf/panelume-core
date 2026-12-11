<?php

declare(strict_types=1);

namespace Panelume\State;

/**
 * Pure evaluator for compiled transition maps.
 * Legality comes only from the declaration map plus the fresh record value.
 */
final class TransitionEvaluator
{
    /**
     * @param  array<string, array{initial: string, transitions: list<array{from: string, to: string, action: string}>, lockAfter: array<string, list<string>>}>  $compiledMap
     */
    public static function evaluate(
        string $actionName,
        string $currentValue,
        array $compiledMap,
    ): TransitionEvaluation {
        foreach ($compiledMap as $field => $block) {
            $matchedAction = false;
            $expectedFrom = null;

            foreach ($block['transitions'] as $transition) {
                if ($transition['action'] !== $actionName) {
                    continue;
                }

                $matchedAction = true;
                $expectedFrom ??= $transition['from'];

                if ($transition['from'] === $currentValue) {
                    return TransitionEvaluation::makeAllowed($field, $currentValue);
                }
            }

            if ($matchedAction) {
                return TransitionEvaluation::makeConflict(
                    field: $field,
                    currentValue: $currentValue,
                    expectedFrom: (string) $expectedFrom,
                );
            }
        }

        // Non-transition actions are not state-guarded.
        return TransitionEvaluation::makeAllowed(null, $currentValue);
    }
}
