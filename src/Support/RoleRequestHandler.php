<?php

declare(strict_types=1);

namespace Panelume\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class RoleRequestHandler
{
    public function index(): JsonResponse
    {
        $roles = Role::with('permissions')->get();

        return response()->json(['roles' => $roles]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255|unique:roles,name',
        ]);

        $guard = config('fastpanel.permissions.guard', 'web');

        $role = Role::create([
            'name' => $data['name'],
            'guard_name' => $guard,
        ]);

        return response()->json(['role' => $role], 201);
    }

    public function show(int $id): JsonResponse
    {
        $role = Role::with('permissions')->findOrFail($id);

        return response()->json(['role' => $role]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $role = Role::query()->findOrFail($id);

        $data = $request->validate([
            'name' => 'required|string|max:255|unique:roles,name,'.$id,
        ]);

        $role->update(['name' => $data['name']]);

        if ($request->has('permissions')) {
            $role->syncPermissions($request->input('permissions', []));
        }

        $role->load('permissions');

        return response()->json(['role' => $role]);
    }

    public function destroy(int $id): JsonResponse
    {
        $role = Role::query()->findOrFail($id);

        if ($role->users()->count() > 0) {
            return response()->json([
                'message' => 'Cannot delete role with assigned users.',
            ], 409);
        }

        $role->delete();

        return response()->json(['message' => 'Role deleted.']);
    }
}
