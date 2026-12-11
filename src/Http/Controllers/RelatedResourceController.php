<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Panelume\Access\ExecutionContextHolder;
use Panelume\Resources\RelatedResourceSearchHandler;
use Panelume\Resources\ResourceRegistry;
use Panelume\Resources\ResourceRequestResolver;

class RelatedResourceController extends Controller
{
    public function __construct(
        private ResourceRegistry $registry,
        private ?ResourceRequestResolver $resourceRequestResolver = null,
        private ?RelatedResourceSearchHandler $relatedResourceSearchHandler = null,
    ) {
        $this->resourceRequestResolver ??= new ResourceRequestResolver($this->registry);
        $this->relatedResourceSearchHandler ??= new RelatedResourceSearchHandler($this->resourceRequestResolver);
    }

    public function search(string $resource): JsonResponse
    {
        $panel = app(ExecutionContextHolder::class)->inspect()?->panel;

        return response()->json([
            'data' => $this->relatedResourceSearchHandler->search(
                $resource,
                (string) request('search', ''),
                $panel,
            ),
        ]);
    }
}
