<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

use Panelume\Support\PanelPath;

class FileUpload extends Field
{
    private string $disk = 'public';

    private string $directory = 'uploads';

    private bool $multiple = false;

    private array $acceptedMimes = [];

    private ?int $maxSizeKb = null;

    private ?string $mediaCollection = null;

    private bool $enableConversions = false;

    public function disk(string $disk): static
    {
        $this->disk = $disk;

        return $this;
    }

    public function directory(string $dir): static
    {
        $this->directory = $dir;

        return $this;
    }

    public function multiple(bool $multiple = true): static
    {
        $this->multiple = $multiple;

        return $this;
    }

    public function accepted(string ...$mimes): static
    {
        $this->acceptedMimes = $mimes;

        return $this;
    }

    public function maxSize(int $kb): static
    {
        $this->maxSizeKb = $kb;

        return $this;
    }

    public function mediaLibrary(string $collection): static
    {
        $this->mediaCollection = $collection;

        return $this;
    }

    public function enableConversions(bool $enable = true): static
    {
        $this->enableConversions = $enable;

        return $this;
    }

    protected function fieldType(): string
    {
        return 'file';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'disk' => $this->disk,
            'directory' => $this->directory,
            'multiple' => $this->multiple,
            'accepted' => implode(',', $this->acceptedMimes),
            'maxSizeKb' => $this->maxSizeKb,
            'uploadUrl' => PanelPath::url('api/upload'),
            'deleteUrl' => PanelPath::url('api/media/'),
            'mediaCollection' => $this->mediaCollection,
            'enableConversions' => $this->enableConversions,
        ];
    }
}
