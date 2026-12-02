<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers\Permission;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Panelume\Support\RoleRequestHandler;

class RoleController extends Controller
{
    public function __construct(
        private ?RoleRequestHandler $roleRequestHandler = null,
    ) {
        $this->roleRequestHandler ??= new RoleRequestHandler;
    }

    public function index(): JsonResponse
    {
        return $this->roleRequestHandler->index();
    }

    public function store(Request $request): JsonResponse
    {
        return $this->roleRequestHandler->store($request);
    }

    public function show(int $id): JsonResponse
    {
        return $this->roleRequestHandler->show($id);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        return $this->roleRequestHandler->update($request, $id);
    }

    public function destroy(int $id): JsonResponse
    {
        return $this->roleRequestHandler->destroy($id);
    }
}
