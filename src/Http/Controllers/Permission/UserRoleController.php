<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers\Permission;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Panelume\Support\UserRoleRequestHandler;

class UserRoleController extends Controller
{
    public function __construct(
        private ?UserRoleRequestHandler $userRoleRequestHandler = null,
    ) {
        $this->userRoleRequestHandler ??= new UserRoleRequestHandler;
    }

    public function index(int $userId): JsonResponse
    {
        return $this->userRoleRequestHandler->index($userId);
    }

    public function sync(Request $request, int $userId): JsonResponse
    {
        return $this->userRoleRequestHandler->sync($request, $userId);
    }

    public function effectivePermissions(int $userId): JsonResponse
    {
        return $this->userRoleRequestHandler->effectivePermissions($userId);
    }
}
