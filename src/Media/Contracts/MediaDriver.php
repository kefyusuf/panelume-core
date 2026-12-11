<?php

declare(strict_types=1);

namespace Panelume\Media\Contracts;

use Illuminate\Http\UploadedFile;

interface MediaDriver
{
    /**
     * Store an uploaded file and return media metadata.
     *
     * @return array{id?: int, pendingId?: string, url: string, thumb_url?: string, name: string, size: int, type: string, collection: string}
     */
    public function store(
        UploadedFile $file,
        ?string $resourceSlug,
        int $modelId,
        ?string $collection
    ): array;

    /**
     * Delete a media record by ID.
     */
    public function delete(int $mediaId): bool;

    /**
     * Retrieve all media items for a given model and optional collection.
     *
     * @return array<int, array{id: int, url: string, thumb_url?: string, name: string, size: int, type: string, collection: string, order?: int}>
     */
    public function getForModel(string $resourceSlug, int $modelId, ?string $collection): array;

    /**
     * Reorder media items by their IDs.
     *
     * @param  array<int>  $ids  Media IDs in the desired order
     */
    public function reorder(array $ids): bool;
}
