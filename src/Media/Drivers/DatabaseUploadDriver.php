<?php

declare(strict_types=1);

namespace Panelume\Media\Drivers;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Panelume\Media\Contracts\RecordMediaDriver;
use Panelume\Resources\Resource;

class DatabaseUploadDriver implements RecordMediaDriver
{
    private string $disk = 'public';

    private string $directory = 'fastpanel-media';

    /**
     * Persist the file on the public disk and track it in fastpanel_media,
     * so gallery delete/reorder operations have real records to act on.
     */
    public function store(
        UploadedFile $file,
        ?string $resourceSlug,
        int $modelId,
        ?string $collection
    ): array {
        $path = $file->store($this->directory, $this->disk);
        /** @var FilesystemAdapter $storage */
        $storage = Storage::disk($this->disk);

        $id = DB::table('fastpanel_media')->insertGetId([
            'disk' => $this->disk,
            'path' => $path,
            'name' => $file->getClientOriginalName(),
            'size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'collection' => $collection ?? 'default',
            'resource' => $resourceSlug,
            'model_id' => $modelId,
            'sort_order' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'id' => $id,
            'url' => $storage->url($path),
            'thumb_url' => $storage->url($path),
            'name' => $file->getClientOriginalName(),
            'size' => $file->getSize(),
            'type' => $file->getMimeType() ?? 'application/octet-stream',
            'collection' => $collection ?? 'default',
        ];
    }

    public function delete(int $mediaId): bool
    {
        $record = DB::table('fastpanel_media')->find($mediaId);

        if ($record === null) {
            return false;
        }

        return $this->deleteRecord($record);
    }

    public function deleteIfAuthorized(int $id, Closure $authorizeOwner): bool
    {
        return DB::transaction(function () use ($id, $authorizeOwner): bool {
            $record = DB::table('fastpanel_media')->lockForUpdate()->find($id);

            return $record !== null
                && $this->ownerAllows($record, $authorizeOwner)
                && $this->deleteRecord($record);
        });
    }

    public function getForRecord(Resource $resource, Model $record, ?string $collection): array
    {
        return $this->getForModel($resource->slug(), (int) $record->getKey(), $collection);
    }

    public function getForModel(string $resourceSlug, int $modelId, ?string $collection): array
    {
        $query = DB::table('fastpanel_media')
            ->where('resource', $resourceSlug)
            ->where('model_id', $modelId)
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($collection !== null) {
            $query->where('collection', $collection);
        }

        return array_map(
            fn ($row) => $this->hydrate((array) $row),
            $query->get()->all(),
        );
    }

    public function reorder(array $ids): bool
    {
        foreach (array_values($ids) as $index => $id) {
            DB::table('fastpanel_media')
                ->where('id', (int) $id)
                ->update(['sort_order' => $index + 1]);
        }

        return true;
    }

    public function reorderIfAuthorized(array $ids, Closure $authorizeOwner): bool
    {
        return DB::transaction(function () use ($ids, $authorizeOwner): bool {
            $records = DB::table('fastpanel_media')->whereIn('id', $ids)
                ->orderBy('id')->lockForUpdate()->get();

            if ($records->count() !== count($ids)
                || ! $records->every(fn (object $record): bool => $this->ownerAllows($record, $authorizeOwner))) {
                return false;
            }

            return $this->reorder($ids);
        });
    }

    /** @param Closure(string, int|string): bool $authorizeOwner */
    private function ownerAllows(object $record, Closure $authorizeOwner): bool
    {
        $modelId = filter_var($record->model_id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return is_string($record->resource)
            && $record->resource !== ''
            && $modelId !== false
            && $authorizeOwner($record->resource, $modelId);
    }

    private function deleteRecord(object $record): bool
    {
        Storage::disk($record->disk)->delete($record->path);

        return DB::table('fastpanel_media')->where('id', $record->id)->delete() === 1;
    }

    /**
     * The Filesystem contract does not expose url(); the concrete adapter does.
     */
    private static function resolveDisk(string $disk): FilesystemAdapter
    {
        /** @var FilesystemAdapter $adapter */
        $adapter = Storage::disk($disk);

        return $adapter;
    }

    private function hydrate(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'url' => self::resolveDisk($row['disk'])->url($row['path']),
            'thumb_url' => self::resolveDisk($row['disk'])->url($row['path']),
            'name' => $row['name'],
            'size' => (int) $row['size'],
            'type' => $row['mime_type'],
            'collection' => $row['collection'],
        ];
    }
}
