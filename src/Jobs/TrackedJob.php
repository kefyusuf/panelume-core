<?php

declare(strict_types=1);

namespace Panelume\Jobs;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Panelume\Models\JobStatus;
use Panelume\Models\PanelumeNotification;
use Panelume\Notifications\SseEventBus;

trait TrackedJob
{
    protected ?string $jobStatusId = null;

    protected ?int $jobUserId = null;

    protected ?string $jobTenantId = null;

    public function initializeTrackedJob(?int $userId = null, ?string $tenantId = null): void
    {
        $this->jobStatusId = (string) Str::uuid();
        $this->jobUserId = $userId;
        $this->jobTenantId = $tenantId;
    }

    public function getJobStatusId(): ?string
    {
        return $this->jobStatusId;
    }

    public function getJobTenantId(): ?string
    {
        return $this->jobTenantId;
    }

    public function updateProgress(int $progress, ?string $message = null): void
    {
        if (!$this->jobStatusId) {
            return;
        }

        $attributes = [
            'progress' => $progress,
            'status' => $progress >= 100 ? 'completed' : 'running',
        ];
        if ($message !== null) {
            $attributes['message'] = $message;
        }

        $this->getJobStatusModel()->where('id', $this->jobStatusId)->update($attributes);

        if ($this->jobUserId && app()->bound(SseEventBus::class)) {
            try {
                app(SseEventBus::class)->push(
                    $this->jobUserId,
                    $progress >= 100 ? 'job.completed' : 'job.progress',
                    [
                        'id' => $this->jobStatusId,
                        'progress' => $progress,
                        'message' => $message,
                        'status' => $progress >= 100 ? 'completed' : 'running',
                    ]
                );
            } catch (\Exception $e) {
                // SSE event dispatch is non-critical — silently continue
            }
        }
    }

    public function markFailed(string $error): void
    {
        if (!$this->jobStatusId) {
            return;
        }

        $this->getJobStatusModel()->where('id', $this->jobStatusId)->update([
            'status' => 'failed',
            'error_message' => $error,
            'completed_at' => now(),
        ]);

        if ($this->jobUserId && app()->bound(SseEventBus::class)) {
            try {
                app(SseEventBus::class)->push(
                    $this->jobUserId,
                    'job.failed',
                    [
                        'id' => $this->jobStatusId,
                        'error' => $error,
                        'status' => 'failed',
                    ]
                );
            } catch (\Exception $e) {
                // Non-critical
            }
        }

        try {
            if ($this->jobUserId) {
                PanelumeNotification::notify(
                    $this->jobUserId,
                    'error',
                    'Job Failed',
                    $error,
                    ['job_id' => $this->jobStatusId]
                );
            }
        } catch (\Exception $e) {
            // Non-critical
        }
    }

    /** Attach a downloadable artifact URL (e.g. failed-row CSV) to the tracked status. */
    public function setOutputUrl(string $url): void
    {
        if (!$this->jobStatusId) {
            return;
        }

        $this->getJobStatusModel()->where('id', $this->jobStatusId)->update([
            'output_url' => $url,
        ]);
    }

    /** Overwrite the tracked status message (e.g. a final summary line). */
    public function setMessage(string $message): void
    {
        if (!$this->jobStatusId) {
            return;
        }

        $this->getJobStatusModel()->where('id', $this->jobStatusId)->update([
            'message' => $message,
        ]);
    }

    public function markCompleted(?string $message = null): void
    {
        if (!$this->jobStatusId) {
            return;
        }

        $this->getJobStatusModel()->where('id', $this->jobStatusId)->update([
            'status' => 'completed',
            'progress' => 100,
            'completed_at' => now(),
        ]);

        if ($this->jobUserId && app()->bound(SseEventBus::class)) {
            try {
                app(SseEventBus::class)->push(
                    $this->jobUserId,
                    'job.completed',
                    [
                        'id' => $this->jobStatusId,
                        'status' => 'completed',
                        'progress' => 100,
                    ]
                );
            } catch (\Exception $e) {
                // Non-critical
            }
        }

        try {
            if ($this->jobUserId) {
                PanelumeNotification::notify(
                    $this->jobUserId,
                    'success',
                    $message ?? 'Job Completed',
                    null,
                    ['job_id' => $this->jobStatusId]
                );
            }
        } catch (\Exception $e) {
            // Non-critical
        }
    }

    private function getJobStatusModel(): Builder
    {
        $modelClass = config('fastpanel.job_status_model', JobStatus::class);

        return $modelClass::query();
    }
}
