<?php

declare(strict_types=1);

namespace Panelume\Media;

use Illuminate\Http\UploadedFile;
use Panelume\Media\Contracts\MediaDriver;
use Panelume\Media\Drivers\BasicUploadDriver;

class MediaLibraryManager implements MediaDriver
{
    private ?MediaDriver $driver = null;

    private array $drivers = [];

    private PendingMediaManager $pendingManager;

    public function __construct(
        PendingMediaManager $pendingManager,
    ) {
        $this->pendingManager = $pendingManager;
    }

    public function registerDriver(string $name, MediaDriver $driver): void
    {
        $this->drivers[$name] = $driver;
        if ($name === 'spatie' && $this->driver === null) {
            $this->driver = $driver;
        }
    }

    public function driver(): MediaDriver
    {
        if ($this->driver !== null) {
            return $this->driver;
        }

        // The database driver tracks uploads in fastpanel_media, enabling
        // gallery delete/reorder; the basic driver only stores files.
        if (config('fastpanel.media.driver') === 'database') {
            return $this->driver = new Drivers\DatabaseUploadDriver;
        }

        return $this->driver = new BasicUploadDriver;
    }

    public function driverName(): string
    {
        return $this->driver !== null ? 'spatie' : 'basic';
    }

    public function store(
        UploadedFile $file,
        ?string $resourceSlug,
        int $modelId,
        ?string $collection
    ): array {
        return $this->driver()->store($file, $resourceSlug, $modelId, $collection);
    }

    public function delete(int $mediaId): bool
    {
        return $this->driver()->delete($mediaId);
    }

    public function getForModel(string $resourceSlug, int $modelId, ?string $collection): array
    {
        return $this->driver()->getForModel($resourceSlug, $modelId, $collection);
    }

    public function reorder(array $ids): bool
    {
        return $this->driver()->reorder($ids);
    }
}
