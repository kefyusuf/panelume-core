<?php

declare(strict_types=1);

namespace Panelume\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Panelume\Actions\Results\ActionResult;
use Panelume\Models\PanelumeNotification;
use Panelume\Resources\Resource;
use Panelume\State\TransitionCompiler;
use Panelume\State\TransitionEvaluator;
use RuntimeException;
use Throwable;

class ResourceActionExecutionHandler
{
    public function __construct(private ?ActionExecutor $executor = null)
    {
        $this->executor ??= new ActionExecutor;
    }

    public function execute(
        Resource $resource,
        string $actionName,
        string $actionLabel,
        Action $action,
        Model $record,
        array $payload,
        ?Authenticatable $user,
    ): ActionResult {
        $result = DB::transaction(function () use ($action, $record, $payload): ActionResult {
            $handled = $action->handle($record, $payload);

            if ($handled instanceof ActionResult) {
                return $handled;
            }

            return ActionResult::success('Action completed.');
        });

        $this->notifySingleResult($user, $actionName, $actionLabel, $resource->slug(), $result);

        return $result;
    }

    /**
     * All-or-nothing bulk (D-06). Any failure rolls back the entire batch.
     *
     * @param  iterable<Model>  $records
     * @return array{success: bool, results: array<int, array{id: mixed, success: bool, message: string}>}
     *
     * @throws RuntimeException when any member fails (after rollback).
     */
    public function bulk(
        Resource $resource,
        string $actionName,
        Action $action,
        iterable $records,
        array $payload,
        ?Authenticatable $user,
    ): array {
        $compiledStates = TransitionCompiler::compile($resource);
        $transition = TransitionCompiler::transitionForAction($compiledStates, $actionName);

        try {
            $results = DB::transaction(function () use ($action, $actionName, $records, $payload, $compiledStates, $transition): array {
                $results = [];

                foreach ($records as $record) {
                    if ($transition !== null) {
                        $current = (string) $record->getAttribute($transition['field']);
                        $evaluation = TransitionEvaluator::evaluate(
                            $actionName,
                            $current,
                            $compiledStates,
                        );
                        if (! $evaluation->allowed()) {
                            throw new RuntimeException(
                                "Record [{$record->getKey()}] cannot perform action [{$actionName}] from state [{$current}]."
                            );
                        }
                    }

                    $handled = $action->handle($record, $payload);
                    $result = $handled instanceof ActionResult
                        ? $handled
                        : ActionResult::success('Action completed.');

                    if (! $result->success) {
                        throw new RuntimeException($result->message ?: 'Bulk action member failed.');
                    }

                    $results[] = [
                        'id' => $record->getKey(),
                        'success' => true,
                        'message' => $result->message,
                    ];
                }

                return $results;
            });
        } catch (Throwable $exception) {
            throw new RuntimeException($exception->getMessage(), 0, $exception);
        }

        $this->notifyBulkResult($user, $actionName, $resource->slug(), $results, true);

        return [
            'success' => true,
            'results' => $results,
        ];
    }

    private function notifySingleResult(
        ?Authenticatable $user,
        string $actionName,
        string $actionLabel,
        string $resourceSlug,
        ActionResult $result,
    ): void {
        if (!$user) {
            return;
        }

        $userId = (int) $user->getAuthIdentifier();

        if ($result->jobId) {
            PanelumeNotification::notify(
                $userId,
                'info',
                $actionLabel.' — Queued',
                $result->message ?: 'Action has been queued.',
                ['action' => $actionName, 'resource' => $resourceSlug, 'job_id' => $result->jobId]
            );

            return;
        }

        if ($result->success) {
            PanelumeNotification::notify(
                $userId,
                'success',
                $actionLabel.' — Completed',
                $result->message ?: 'Action completed successfully.',
                ['action' => $actionName, 'resource' => $resourceSlug]
            );

            return;
        }

        PanelumeNotification::notify(
            $userId,
            'error',
            $actionLabel.' — Failed',
            $result->message ?: 'Action failed.',
            ['action' => $actionName, 'resource' => $resourceSlug]
        );
    }

    /**
     * @param  array<int, array{id: mixed, success: bool, message: string}>  $results
     */
    private function notifyBulkResult(
        ?Authenticatable $user,
        string $actionName,
        string $resourceSlug,
        array $results,
        bool $allSuccess,
    ): void {
        if (!$user) {
            return;
        }

        $userId = (int) $user->getAuthIdentifier();
        $successCount = collect($results)->filter(fn (array $result): bool => $result['success'])->count();

        PanelumeNotification::notify(
            $userId,
            'success',
            $actionName.' — '.$successCount.' records',
            'Bulk action completed successfully.',
            ['action' => $actionName, 'resource' => $resourceSlug, 'success_count' => $successCount]
        );
    }
}
