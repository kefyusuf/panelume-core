<?php

declare(strict_types=1);

namespace Panelume\Media\Contracts;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Panelume\Resources\Resource;

interface RecordMediaDriver extends MediaDriver
{
    /**
     * List media attached to an authorized resource and record.
     *
     * @return array<int, array{id: int, url: string, thumb_url?: string, name: string, size: int, type: string, collection: string, order?: int}>
     */
    public function getForRecord(Resource $resource, Model $record, ?string $collection): array;

    /**
     * Resolve the persisted owner and delete only when authorized.
     *
     * @param  Closure(string, int|string): bool  $authorizeOwner
     */
    public function deleteIfAuthorized(int $id, Closure $authorizeOwner): bool;

    /**
     * Resolve and authorize all owners before applying any order changes.
     *
     * @param  list<int>  $ids
     * @param  Closure(string, int|string): bool  $authorizeOwner
     */
    public function reorderIfAuthorized(array $ids, Closure $authorizeOwner): bool;
}
