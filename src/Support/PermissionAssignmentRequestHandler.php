<?php

declare(strict_types=1);

namespace Panelume\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class PermissionAssignmentRequestHandler
{
    public function index(int $roleId): JsonResponse
    {
        $role = Role::query()->with('permissions')->findOrFail($roleId);

        return response()->json([
            'role' => $role,
            'permissions' => $role->permissions()->pluck('name'),
        ]);
    }

    public function sync(Request $request, int $roleId): JsonResponse
    {
        $role = Role::query()->findOrFail($roleId);

        $data = $request->validate([
            'permissions' => 'present|array',
            'permissions.*' => 'string',
        ]);

        $role->syncPermissions($data['permissions']);
        $role->load('permissions');

        return response()->json([
            'role' => $role,
            'permissions' => $role->permissions()->pluck('name'),
        ]);
    }
}
