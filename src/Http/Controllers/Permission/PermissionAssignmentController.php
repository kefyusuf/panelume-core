<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers\Permission;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Panelume\Support\PermissionAssignmentRequestHandler;

class PermissionAssignmentController extends Controller
{
    public function __construct(
        private ?PermissionAssignmentRequestHandler $permissionAssignmentRequestHandler = null,
    ) {
        $this->permissionAssignmentRequestHandler ??= new PermissionAssignmentRequestHandler;
    }

    public function index(int $roleId): JsonResponse
    {
        return $this->permissionAssignmentRequestHandler->index($roleId);
    }

    public function sync(Request $request, int $roleId): JsonResponse
    {
        return $this->permissionAssignmentRequestHandler->sync($request, $roleId);
    }
}
