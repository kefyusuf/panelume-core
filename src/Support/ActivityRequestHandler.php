<?php

declare(strict_types=1);

namespace Panelume\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Panelume\Access\ExecutionContextHolder;
use Panelume\Models\Activity;
use Panelume\Tenancy\NullTenancyAdapter;
use Panelume\Tenancy\TenancyAdapter;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ActivityRequestHandler
{
    public function index(array $filters): JsonResponse
    {
        $query = $this->scopedQuery();

        // Eager-load actor when the configured user model exists (audit rows may be anonymous).
        $userModel = config('fastpanel.permissions.user_model', 'App\\Models\\User');
        if (class_exists($userModel)) {
            $query->with('user');
        }

        if ($resource = ($filters['resource'] ?? null)) {
            $query->where('resource_slug', $resource);
        }

        if ($action = ($filters['action'] ?? null)) {
            $query->where('action', $action);
        }

        if ($from = ($filters['from'] ?? null)) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to = ($filters['to'] ?? null)) {
            $query->whereDate('created_at', '<=', $to);
        }

        if ($panelId = ($filters['panel'] ?? null)) {
            $query->where('panel_id', $panelId);
        }

        if (isset($filters['user_id']) && $filters['user_id'] !== '') {
            $query->where('user_id', $filters['user_id']);
        }

        $query->latest();

        $perPage = min((int) ($filters['per_page'] ?? 25), 100);
        $activities = $query->paginate($perPage);

        return response()->json($activities);
    }

    public function show(int $id): JsonResponse
    {
        $activity = $this->scopedQuery()->findOrFail($id);

        return response()->json(['data' => $activity]);
    }

    /** @return Builder<Activity> */
    private function scopedQuery(): Builder
    {
        $context = app(ExecutionContextHolder::class)->inspect();
        /** @var TenancyAdapter $tenancy */
        $tenancy = app(TenancyAdapter::class);
        $tenantId = $tenancy->tenantId();
        if ($context === null || ($tenantId === null && ! ($tenancy instanceof NullTenancyAdapter))) {
            throw new NotFoundHttpException('Activity scope not found.');
        }

        return Activity::query()
            ->where('panel_id', $context->panel->id)
            ->where('tenant_id', $tenantId);
    }
}
