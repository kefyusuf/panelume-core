<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers\Permission;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Panelume\Services\PermissionService;
use Panelume\Support\PermissionRequestHandler;

class PermissionController extends Controller
{
    public function __construct(
        private PermissionService $permissionService,
        private ?PermissionRequestHandler $permissionRequestHandler = null,
    ) {
        $this->permissionRequestHandler ??= new PermissionRequestHandler($this->permissionService);
    }

    public function index(): JsonResponse
    {
        return $this->permissionRequestHandler->index();
    }

    public function sync(Request $request): JsonResponse
    {
        return $this->permissionRequestHandler->sync($request);
    }
}
