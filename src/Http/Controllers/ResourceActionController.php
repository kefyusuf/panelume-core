<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Panelume\Access\AccessProblem;
use Panelume\Access\ExecutionContextHolder;
use Panelume\Actions\ResourceActionExecutionHandler;
use Panelume\Actions\ResourceActionRequestContextResolver;
use Panelume\Actions\ResourceActionRequestHandler;
use Panelume\Actions\ResourceActionResolver;
use Panelume\Actions\ResourceBulkActionHandler;
use Panelume\Resources\Resource;
use Panelume\Resources\ResourceRecordRequestContextResolver;
use Panelume\Resources\ResourceRegistry;
use Panelume\Resources\ResourceRequestResolver;
use Panelume\State\TransitionCompiler;
use Panelume\State\TransitionEvaluator;
use Panelume\Support\RequestId;
use Panelume\Support\ResourceAuthorizer;

class ResourceActionController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private ResourceRegistry $registry,
        private ?ResourceActionExecutionHandler $resourceActionExecutionHandler = null,
        private ?ResourceRequestResolver $resourceRequestResolver = null,
        private ?ResourceActionResolver $resourceActionResolver = null,
        private ?ResourceRecordRequestContextResolver $resourceRecordRequestContextResolver = null,
        private ?ResourceActionRequestContextResolver $resourceActionRequestContextResolver = null,
        private ?ResourceBulkActionHandler $resourceBulkActionHandler = null,
        private ?ResourceActionRequestHandler $resourceActionRequestHandler = null,
        private ?ExecutionContextHolder $executionContextHolder = null,
    ) {
        $this->resourceActionExecutionHandler ??= new ResourceActionExecutionHandler;
        $this->resourceRequestResolver ??= new ResourceRequestResolver($this->registry);
        $this->resourceActionResolver ??= new ResourceActionResolver;
        $this->resourceRecordRequestContextResolver ??= new ResourceRecordRequestContextResolver(
            $this->resourceRequestResolver,
        );
        $this->resourceActionRequestContextResolver ??= new ResourceActionRequestContextResolver(
            $this->resourceRecordRequestContextResolver,
            $this->resourceActionResolver,
        );
        $this->resourceBulkActionHandler ??= new ResourceBulkActionHandler(
            $this->resourceRequestResolver,
            $this->resourceActionResolver,
            $this->resourceActionExecutionHandler,
        );
        $this->resourceActionRequestHandler ??= new ResourceActionRequestHandler(
            $this->resourceActionExecutionHandler,
            $this->resourceBulkActionHandler,
        );
        $this->executionContextHolder ??= app()->bound(ExecutionContextHolder::class)
            ? app(ExecutionContextHolder::class)
            : null;
    }

    public function execute(string $resource, int $id, string $action): JsonResponse
    {
        $context = $this->resourceActionRequestContextResolver->resolve($resource, $id, $action);

        $denial = $this->reauthorizationDenial($context->resource, $context->record);
        if ($denial !== null) {
            return $denial;
        }

        $stale = $this->staleGuardResponse($context->resource, $context->record, $context->actionName);
        if ($stale !== null) {
            return $stale;
        }

        return $this->resourceActionRequestHandler->execute(
            $context,
            request()->all(),
            request()->user(),
        );
    }

    /**
     * Zero-side-effect prepare: schema-derived metadata only.
     * Never invokes Action::handle(), never writes notifications, never persists.
     */
    public function prepare(string $resource, int $id, string $action): JsonResponse
    {
        $context = $this->resourceActionRequestContextResolver->resolve($resource, $id, $action);

        $denial = $this->reauthorizationDenial($context->resource, $context->record);
        if ($denial !== null) {
            return $denial;
        }

        $schema = $context->action->toSchema();
        $state = TransitionCompiler::transitionForAction(
            TransitionCompiler::compile($context->resource),
            $context->actionName,
        );

        return new JsonResponse([
            'action' => $context->actionName,
            'label' => $schema['label'],
            'visible' => $schema['visible'],
            'requiresConfirmation' => $schema['requiresConfirmation'],
            'confirm' => $schema['confirm'],
            'state' => $state,
            'defaults' => (object) [],
            'form' => [],
        ]);
    }

    public function bulk(string $resource, string $action): JsonResponse
    {
        return $this->resourceActionRequestHandler->bulk(
            $resource,
            $action,
            request()->all(),
            request()->user(),
        );
    }

    /**
     * D-05: re-authorize execute. Present ExecutionContext is the authority;
     * unbound holder falls back to record update + action gate checks.
     */
    private function reauthorizationDenial(Resource $resource, Model $record): ?JsonResponse
    {
        $actor = request()->user();

        if (! Gate::forUser($actor)->check('executeFastPanelActions')) {
            return AccessProblem::operationForbidden()->toResponse(
                app(RequestId::class)->for(request()),
            );
        }

        if ($this->executionContextHolder?->hasContext() === true) {
            $ctx = $this->executionContextHolder->requireContext();
            $authorizer = new ResourceAuthorizer;
            $allowed = $authorizer->allows(
                $ctx->actor,
                'update',
                $resource,
                $ctx->panel->id,
                $record,
            );

            if (! $allowed) {
                return AccessProblem::operationForbidden()->toResponse(
                    app(RequestId::class)->for(request()),
                );
            }

            return null;
        }

        try {
            $this->authorize('update', $record);
        } catch (AuthorizationException) {
            return AccessProblem::operationForbidden()->toResponse(
                app(RequestId::class)->for(request()),
            );
        }

        return null;
    }

    /**
     * D-09: stale-guard. Reads only the fresh server-resolved record value.
     */
    private function staleGuardResponse(
        Resource $resource,
        Model $record,
        string $actionName,
    ): ?JsonResponse {
        $compiled = TransitionCompiler::compile($resource);
        $transition = TransitionCompiler::transitionForAction($compiled, $actionName);
        if ($transition === null) {
            return null;
        }

        $current = (string) $record->getAttribute($transition['field']);
        $evaluation = TransitionEvaluator::evaluate($actionName, $current, $compiled);
        if ($evaluation->allowed()) {
            return null;
        }

        return AccessProblem::stateConflict([$transition['field'] => $current])->toResponse(
            app(RequestId::class)->for(request()),
        );
    }
}
