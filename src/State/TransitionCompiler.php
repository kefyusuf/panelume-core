<?php

declare(strict_types=1);

namespace Panelume\State;

use LogicException;
use Panelume\Actions\Action;
use Panelume\Resources\Resource;

/**
 * Pure compiler for Resource::transitions() declarations.
 * No HTTP, DB, or container lookups.
 */
final class TransitionCompiler
{
    /**
     * @return array<string, array{initial: string, transitions: list<array{from: string, to: string, action: string}>, lockAfter: array<string, list<string>>}>
     */
    public static function compile(Resource $resource): array
    {
        $slug = $resource->slug();
        $declarations = $resource->transitions();
        $actionNames = [];
        foreach ($resource->actions() as $action) {
            if ($action instanceof Action) {
                $actionNames[$action->getName()] = true;
            }
        }

        $compiled = [];

        foreach ($declarations as $field => $declaration) {
            if ($field === '') {
                throw new LogicException("Resource [{$slug}] declared an invalid state field name.");
            }

            if (! is_array($declaration)) {
                throw new LogicException("Resource [{$slug}] declared an invalid transitions block for field [{$field}].");
            }

            $initial = $declaration['initial'] ?? null;
            if (! is_string($initial) || $initial === '') {
                throw new LogicException("Resource [{$slug}] must declare an initial state for field [{$field}].");
            }

            $transitions = $declaration['transitions'] ?? null;
            if (! is_array($transitions) || $transitions === []) {
                throw new LogicException("Resource [{$slug}] declared an empty transitions list for field [{$field}].");
            }

            $normalized = [];
            $seenPairs = [];
            $targets = [];

            foreach ($transitions as $index => $transition) {
                if (! is_array($transition)) {
                    throw new LogicException("Resource [{$slug}] declared an invalid transition at index [{$index}] for field [{$field}].");
                }

                $from = $transition['from'] ?? null;
                $to = $transition['to'] ?? null;
                $actionName = $transition['action'] ?? null;

                if (! is_string($from) || $from === '' || ! is_string($to) || $to === '' || ! is_string($actionName) || $actionName === '') {
                    throw new LogicException("Resource [{$slug}] declared an incomplete transition at index [{$index}] for field [{$field}].");
                }

                if ($from === $to) {
                    throw new LogicException("Resource [{$slug}] declared a self-transition [{$from}->{$to}] for field [{$field}].");
                }

                if (! isset($actionNames[$actionName])) {
                    throw new LogicException("Resource [{$slug}] transition [{$from}->{$to}] references unknown action [{$actionName}].");
                }

                $pairKey = "{$from}\0{$to}";
                if (isset($seenPairs[$pairKey])) {
                    throw new LogicException("Resource [{$slug}] declared duplicate transition [{$from}->{$to}] for field [{$field}].");
                }
                $seenPairs[$pairKey] = true;
                $targets[$to] = true;

                $normalized[] = [
                    'from' => $from,
                    'to' => $to,
                    'action' => $actionName,
                ];
            }

            $lockAfter = $declaration['lockAfter'] ?? [];
            if (! is_array($lockAfter)) {
                throw new LogicException("Resource [{$slug}] declared an invalid lockAfter block for field [{$field}].");
            }

            $normalizedLocks = [];
            foreach ($lockAfter as $state => $fields) {
                if (! is_string($state) || $state === '') {
                    throw new LogicException("Resource [{$slug}] declared an invalid lockAfter state for field [{$field}].");
                }
                if (! isset($targets[$state])) {
                    throw new LogicException("Resource [{$slug}] lockAfter names state [{$state}] which is never a transition target for field [{$field}].");
                }
                if (! is_array($fields) || $fields === []) {
                    throw new LogicException("Resource [{$slug}] declared an empty lockAfter field list for state [{$state}] on field [{$field}].");
                }
                foreach ($fields as $lockedField) {
                    if (! is_string($lockedField) || $lockedField === '') {
                        throw new LogicException("Resource [{$slug}] declared an invalid lockAfter field name for state [{$state}] on field [{$field}].");
                    }
                }
                $normalizedLocks[$state] = array_values($fields);
            }

            $compiled[$field] = [
                'initial' => $initial,
                'transitions' => $normalized,
                'lockAfter' => $normalizedLocks,
            ];
        }

        return $compiled;
    }

    /**
     * @param  array<string, array{initial: string, transitions: list<array{from: string, to: string, action: string}>, lockAfter: array<string, list<string>>}>  $compiledMap
     * @return array{field: string, from: string, to: string}|null
     */
    public static function transitionForAction(array $compiledMap, string $actionName): ?array
    {
        foreach ($compiledMap as $field => $block) {
            foreach ($block['transitions'] as $transition) {
                if ($transition['action'] === $actionName) {
                    return [
                        'field' => $field,
                        'from' => $transition['from'],
                        'to' => $transition['to'],
                    ];
                }
            }
        }

        return null;
    }
}
