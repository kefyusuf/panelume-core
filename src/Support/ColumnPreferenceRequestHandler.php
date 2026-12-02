<?php

declare(strict_types=1);

namespace Panelume\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ColumnPreferenceRequestHandler
{
    public function index(?Authenticatable $user, ?string $resource): JsonResponse
    {
        if (!$user) {
            return response()->json(['data' => null]);
        }

        $userId = (int) $user->getAuthIdentifier();
        $preferences = $this->getPreferences($userId, $resource);

        return response()->json(['data' => $preferences]);
    }

    public function store(
        ?Authenticatable $user,
        mixed $resource,
        mixed $columns,
        mixed $widths,
    ): JsonResponse {
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if (!$resource || !$columns) {
            return response()->json(['message' => 'Resource and columns are required.'], 422);
        }

        $userId = (int) $user->getAuthIdentifier();
        $key = 'fp_column_prefs_'.$userId.'_'.$resource;

        $data = [
            'resource' => $resource,
            'columns' => $columns,
            'widths' => $widths,
            'updated_at' => now()->toIso8601String(),
        ];

        $store = config('fastpanel.column_preference_store', 'cache');

        if ($store === 'database' && $this->hasPreferencesTable()) {
            DB::table('column_preferences')->updateOrInsert(
                ['user_id' => $userId, 'resource' => $resource],
                ['columns' => json_encode($columns), 'widths' => $widths ? json_encode($widths) : null, 'updated_at' => now()]
            );
        } else {
            Cache::forever($key, $data);
        }

        return response()->json(['data' => $data]);
    }

    private function getPreferences(int $userId, ?string $resource): ?array
    {
        if (!$resource) {
            return null;
        }

        $store = config('fastpanel.column_preference_store', 'cache');
        $key = 'fp_column_prefs_'.$userId.'_'.$resource;

        if ($store === 'database' && $this->hasPreferencesTable()) {
            $row = DB::table('column_preferences')
                ->where('user_id', $userId)
                ->where('resource', $resource)
                ->first();

            if ($row) {
                return [
                    'resource' => $row->resource,
                    'columns' => json_decode($row->columns, true),
                    'widths' => $row->widths ? json_decode($row->widths, true) : null,
                    'updated_at' => $row->updated_at,
                ];
            }

            return null;
        }

        $cached = Cache::get($key);

        return $cached ?: null;
    }

    private function hasPreferencesTable(): bool
    {
        try {
            return Schema::hasTable('column_preferences');
        } catch (\Exception) {
            return false;
        }
    }
}
