<?php

declare(strict_types=1);

namespace Panelume\Media\Drivers;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Panelume\Media\Contracts\MediaDriver;

class BasicUploadDriver implements MediaDriver
{
    private string $disk = 'public';

    private string $directory = 'fastpanel-uploads';

    public function store(
        UploadedFile $file,
        ?string $resourceSlug,
        int $modelId,
        ?string $collection
    ): array {
        $path = $file->store($this->directory, $this->disk);

        $fullUrl = Storage::disk($this->disk)->url($path);

        return [
            'url' => $fullUrl,
            'thumb_url' => $fullUrl,
            'name' => $file->getClientOriginalName(),
            'size' => $file->getSize(),
            'type' => $file->getMimeType() ?? 'application/octet-stream',
            'collection' => $collection ?? 'default',
        ];
    }

    public function delete(int $mediaId): bool
    {
        // Basic driver does not track media records in database,
        // so deletion by ID is not supported.
        return false;
    }

    public function getForModel(string $resourceSlug, int $modelId, ?string $collection): array
    {
        // Basic driver does not track media per model.
        return [];
    }

    public function reorder(array $ids): bool
    {
        // Basic driver does not support reordering.
        return false;
    }
}
