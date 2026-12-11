<?php

declare(strict_types=1);

namespace Panelume\Resources;

use Illuminate\Http\JsonResponse;
use Panelume\Access\AccessProblem;
use Panelume\Support\RequestId;
use Panelume\Tables\Query\TableDataResolver;
use Panelume\Tables\Query\TableDataResponseFactory;
use Panelume\Tables\Query\TableSummaryResolver;

class ResourceTableDataHandler
{
    public function __construct(
        private ?TableDataResolver $tableDataResolver = null,
        private ?TableDataResponseFactory $tableDataResponseFactory = null,
        private ?TableSummaryResolver $tableSummaryResolver = null,
    ) {
        $this->tableDataResolver ??= app(TableDataResolver::class);
        $this->tableDataResponseFactory ??= app(TableDataResponseFactory::class);
        $this->tableSummaryResolver ??= app(TableSummaryResolver::class);
    }

    public function index(
        Resource $resource,
        array $parameters,
        ?NestedResourceContext $parentContext = null,
    ): JsonResponse {
        try {
            $result = $this->tableDataResolver->resolve($resource, $parameters, $parentContext);
            $summaries = $this->tableSummaryResolver->resolve($resource, $parameters, $result, $parentContext);
        } catch (\InvalidArgumentException $exception) {
            $detail = $exception->getMessage();

            return AccessProblem::validationFailed(['query' => [$detail]], $detail)
                ->toResponse(app(RequestId::class)->for(request()));
        }

        return $this->tableDataResponseFactory->make($result, $summaries);
    }
}
