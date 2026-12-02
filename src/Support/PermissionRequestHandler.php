<?php

declare(strict_types=1);

namespace Panelume\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Panelume\Services\PermissionService;
use Spatie\Permission\Models\Permission;

class PermissionRequestHandler
{
    public function __construct(
        private PermissionService $permissionService,
    ) {}

    public function index(): JsonResponse
    {
        $permissions = Permission::all();

        $grouped = [];
        foreach ($permissions as $permission) {
            $parts = explode('.', $permission->name);
            if (count($parts) >= 3) {
                $grouped[$parts[1]][] = $parts[2];

                continue;
            }

            $grouped['other'][] = $permission->name;
        }

        return response()->json([
            'permissions' => $permissions,
            'grouped' => $grouped,
        ]);
    }

    public function sync(Request $request): JsonResponse
    {
        $resourceSlugs = $request->input('resources');

        $created = $this->permissionService->syncPermissions($resourceSlugs);

        return response()->json([
            'message' => 'Permissions synchronized.',
            'created' => $created,
            'count' => count($created),
        ]);
    }
}
