<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Panelume\Support\ActivityRequestHandler;

class ActivityController extends Controller
{
    public function __construct(
        private ?ActivityRequestHandler $activityRequestHandler = null,
    ) {
        $this->activityRequestHandler ??= new ActivityRequestHandler;
    }

    public function index(): JsonResponse
    {
        return $this->activityRequestHandler->index(request()->all());
    }

    public function show(int $id): JsonResponse
    {
        return $this->activityRequestHandler->show($id);
    }
}
