<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Panelume\Relations\LegacyRelationDataHandler;
use Panelume\Relations\RelationDataRequestHandler;
use Panelume\Relations\RelationInputRulesBuilder;
use Panelume\Relations\RelationManagerDataHandler;
use Panelume\Relations\RelationManagerResolver;
use Panelume\Relations\RelationRecordAccess;
use Panelume\Relations\RelationRequestContextResolver;
use Panelume\Resources\ResourceRegistry;
use Panelume\Resources\ResourceRequestResolver;
use Panelume\Tables\Query\TableDataResponseFactory;

class RelationDataController extends Controller
{
    public function __construct(
        private ResourceRegistry $registry,
        private ?RelationManagerResolver $relationManagerResolver = null,
        private ?RelationInputRulesBuilder $relationInputRulesBuilder = null,
        private ?TableDataResponseFactory $tableDataResponseFactory = null,
        private ?RelationManagerDataHandler $relationManagerDataHandler = null,
        private ?LegacyRelationDataHandler $legacyRelationDataHandler = null,
        private ?RelationDataRequestHandler $relationDataRequestHandler = null,
        private ?ResourceRequestResolver $resourceRequestResolver = null,
        private ?RelationRequestContextResolver $relationRequestContextResolver = null,
        private ?RelationRecordAccess $recordAccess = null,
    ) {
        $this->relationManagerResolver ??= new RelationManagerResolver;
        $this->relationInputRulesBuilder ??= new RelationInputRulesBuilder;
        $this->tableDataResponseFactory ??= $this->resolveTableDataResponseFactory();
        $this->relationManagerDataHandler ??= new RelationManagerDataHandler(
            $this->relationInputRulesBuilder,
            $this->tableDataResponseFactory,
        );
        $this->legacyRelationDataHandler ??= new LegacyRelationDataHandler($this->relationInputRulesBuilder);
        $this->relationDataRequestHandler ??= new RelationDataRequestHandler(
            $this->relationManagerDataHandler,
            $this->legacyRelationDataHandler,
        );
        $this->resourceRequestResolver ??= new ResourceRequestResolver($this->registry);
        $this->relationRequestContextResolver ??= new RelationRequestContextResolver(
            $this->resourceRequestResolver,
            $this->relationManagerResolver,
        );
    }

    /**
     * List related records for a parent resource.
     */
    public function index(string $resource, int $id, string $relation): JsonResponse
    {
        $context = $this->relationRequestContextResolver->resolve($resource, $id, $relation, 'view');
        $this->recordAccess()->restrictIndex($context);

        return $this->relationDataRequestHandler->index(
            $context,
            request()->all(),
            (int) request('per_page', 15),
        );
    }

    /**
     * Create a new related record (HasMany) or attach (BelongsToMany).
     */
    public function store(string $resource, int $id, string $relation): JsonResponse
    {
        $context = $this->relationRequestContextResolver->resolve($resource, $id, $relation, 'update');
        $this->recordAccess()->authorizeStore($context, request()->all());

        return $this->relationDataRequestHandler->store(
            $context,
            request()->all(),
        );
    }

    /**
     * Update a related record (HasMany) or pivot data (BelongsToMany).
     */
    public function update(string $resource, int $id, string $relation, mixed $relatedId): JsonResponse
    {
        $context = $this->relationRequestContextResolver->resolve($resource, $id, $relation, 'update');
        $this->recordAccess()->authorizeExisting($context, $relatedId, 'update');

        return $this->relationDataRequestHandler->update(
            $context,
            $relatedId,
            request()->all(),
        );
    }

    /**
     * Delete a related record (HasMany) or detach (BelongsToMany).
     */
    public function destroy(string $resource, int $id, string $relation, mixed $relatedId): Response
    {
        $context = $this->relationRequestContextResolver->resolve($resource, $id, $relation, 'update');
        $ability = $context->relationship instanceof BelongsToMany ? 'update' : 'delete';
        $this->recordAccess()->authorizeExisting($context, $relatedId, $ability);

        return $this->relationDataRequestHandler->destroy(
            $context,
            $relatedId,
        );
    }

    private function recordAccess(): RelationRecordAccess
    {
        return $this->recordAccess ??= app(RelationRecordAccess::class);
    }

    private function resolveTableDataResponseFactory(): TableDataResponseFactory
    {
        if (function_exists('app')) {
            try {
                return app(TableDataResponseFactory::class);
            } catch (\Throwable) {
                return new TableDataResponseFactory;
            }
        }

        return new TableDataResponseFactory;
    }
}
