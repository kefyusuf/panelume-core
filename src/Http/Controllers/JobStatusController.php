<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Panelume\Models\JobStatus;
use Panelume\Tenancy\NullTenancyAdapter;
use Panelume\Tenancy\TenancyAdapter;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class JobStatusController extends Controller
{
    private TenancyAdapter $tenancy;

    public function __construct(?TenancyAdapter $tenancy = null)
    {
        $this->tenancy = $tenancy ?? new NullTenancyAdapter;
    }

    public function show(string $id): JsonResponse
    {
        $query = JobStatus::query()->where('id', $id);

        $tenantId = $this->tenancy->tenantId();
        if ($tenantId !== null) {
            $query->where('tenant_id', $tenantId);
        }

        $job = $query->first();

        if (!$job) {
            throw new NotFoundHttpException("Job [{$id}] not found.");
        }

        return response()->json([
            'id' => $job->id,
            'status' => $job->status,
            'progress' => $job->progress,
            'message' => $job->message,
            'error_message' => $job->error_message,
            'output_url' => $job->output_url,
            'started_at' => $job->started_at,
            'completed_at' => $job->completed_at,
        ]);
    }
}
