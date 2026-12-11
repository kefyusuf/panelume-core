<?php

declare(strict_types=1);

namespace Panelume\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class PendingMediaManager
{
    /**
     * The cache/store key prefix for pending uploads.
     */
    private string $cachePrefix = 'fastpanel_pending_media_';

    /**
     * Get the cache key for the current session, with fallback for CLI/testing.
     */
    private function cacheKey(): string
    {
        try {
            $sessionId = session()->getId();
        } catch (\Throwable $e) {
            $sessionId = 'cli-'.hash('xxh3', getcwd() ?: 'default');
        }

        return $this->cachePrefix.($sessionId ?: 'fallback');
    }

    /**
     * Store a pending upload and return a unique pending ID.
     */
    public function add(UploadedFile $file, ?string $resourceSlug = null, ?string $collection = null): string
    {
        $pendingId = (string) Str::uuid();

        // Store the file temporarily on the default disk
        $tempPath = $file->store('fastpanel-pending/'.$pendingId, 'local');

        $entry = [
            'pending_id' => $pendingId,
            'temp_path' => $tempPath,
            'original_name' => $file->getClientOriginalName(),
            'size' => $file->getSize(),
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'resource_slug' => $resourceSlug,
            'collection' => $collection ?? 'default',
            'created_at' => now()->toISOString(),
        ];

        // Merge with existing pending entries for this session
        $existing = $this->getAll();
        $existing[$pendingId] = $entry;

        Cache::put($this->cacheKey(), $existing, now()->addHours(6));

        return $pendingId;
    }

    /**
     * Associate all pending media with a newly created model.
     *
     * @param  object  $model  The Eloquent model that implements HasMedia
     * @param  string|null  $resourceSlug  Optional resource slug filter
     */
    public function associatePending(object $model, ?string $resourceSlug = null): void
    {
        $pending = $this->getAll();

        if (empty($pending)) {
            return;
        }

        foreach ($pending as $pendingId => $entry) {
            if ($resourceSlug !== null && $entry['resource_slug'] !== $resourceSlug) {
                continue;
            }

            $tempPath = storage_path('app/'.$entry['temp_path']);

            if (!file_exists($tempPath)) {
                continue;
            }

            try {
                $model->addMedia($tempPath)
                    ->usingName(pathinfo($entry['original_name'], PATHINFO_FILENAME))
                    ->usingFileName($entry['original_name'])
                    ->toMediaCollection($entry['collection']);

                // Clean up temp file
                @unlink($tempPath);
            } catch (\Exception $e) {
                report($e);
            }

            // Remove the pending entry
            unset($pending[$pendingId]);
        }

        Cache::put($this->cacheKey(), $pending, now()->addHours(6));
    }

    /**
     * Get all pending media entries for the current session.
     *
     * @return array<string, array>
     */
    public function getAll(): array
    {
        return Cache::get($this->cacheKey(), []);
    }

    /**
     * Get a single pending media entry by its pending ID.
     */
    public function get(string $pendingId): ?array
    {
        return $this->getAll()[$pendingId] ?? null;
    }

    /**
     * Remove a pending media entry.
     */
    public function remove(string $pendingId): void
    {
        $pending = $this->getAll();

        if (isset($pending[$pendingId])) {
            $tempPath = storage_path('app/'.$pending[$pendingId]['temp_path']);
            if (file_exists($tempPath)) {
                @unlink($tempPath);
            }

            unset($pending[$pendingId]);

            Cache::put($this->cacheKey(), $pending, now()->addHours(6));
        }
    }

    /**
     * Clear all pending media entries for the current session.
     */
    public function clear(): void
    {
        $pending = $this->getAll();

        foreach ($pending as $entry) {
            $tempPath = storage_path('app/'.$entry['temp_path']);
            if (file_exists($tempPath)) {
                @unlink($tempPath);
            }
        }

        Cache::forget($this->cacheKey());
    }
}
