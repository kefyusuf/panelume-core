<?php

declare(strict_types=1);

namespace Panelume\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class UserRoleRequestHandler
{
    public function index(int $userId): JsonResponse
    {
        $user = $this->findUser($userId);

        return response()->json([
            'user' => $user,
            'roles' => $this->getRoleNames($user),
        ]);
    }

    public function sync(Request $request, int $userId): JsonResponse
    {
        $user = $this->findUser($userId);

        $data = $request->validate([
            'roles' => 'present|array',
            'roles.*' => 'string',
        ]);

        $this->syncRoles($user, $data['roles']);

        return response()->json([
            'user' => $user,
            'roles' => $this->getRoleNames($user),
        ]);
    }

    public function effectivePermissions(int $userId): JsonResponse
    {
        $user = $this->findUser($userId);
        $permissions = $this->getAllPermissions($user);

        return response()->json([
            'user' => $user,
            'permissions' => $permissions,
            'permissionNames' => $permissions->pluck('name')->all(),
        ]);
    }

    private function findUser(int $id): Model
    {
        $modelClass = config('fastpanel.permissions.user_model', 'App\Models\User');

        if (! is_string($modelClass) || ! class_exists($modelClass)) {
            abort(500, "User model [{$modelClass}] not found.");
        }

        $model = app($modelClass);

        if (! $model instanceof Model) {
            abort(500, "User model [{$modelClass}] is not an Eloquent model.");
        }

        if (! method_exists($model, 'getRoleNames')) {
            abort(500, 'User model does not use Spatie\Permission\Traits\HasRoles trait.');
        }

        return $model->newQuery()->findOrFail($id);
    }

    /**
     * @return list<string>
     */
    private function getRoleNames(Model $user): array
    {
        $roles = Collection::wrap(call_user_func([$user, 'getRoleNames']));

        return $roles->values()->map(static fn ($role): string => (string) $role)->all();
    }

    /**
     * @param  list<string>  $roles
     */
    private function syncRoles(Model $user, array $roles): void
    {
        call_user_func([$user, 'syncRoles'], $roles);
    }

    /**
     * @return Collection<int, mixed>
     */
    private function getAllPermissions(Model $user): Collection
    {
        return Collection::wrap(call_user_func([$user, 'getAllPermissions']))->values();
    }
}
