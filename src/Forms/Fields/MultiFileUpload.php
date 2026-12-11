<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

use Panelume\Support\PanelPath;

class MultiFileUpload extends Field
{
    private string $disk = 'public';

    private string $directory = 'uploads';

    private array $acceptedMimes = [];

    private ?int $maxSizeKb = null;

    private bool $sortable = true;

    public function disk(string $disk): static
    {
        $this->disk = $disk;

        return $this;
    }

    public function directory(string $directory): static
    {
        $this->directory = $directory;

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

    public function sortable(bool $sortable = true): static
    {
        $this->sortable = $sortable;

        return $this;
    }

    protected function fieldType(): string
    {
        return 'multifile';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'disk' => $this->disk,
            'directory' => $this->directory,
            'accepted' => implode(',', $this->acceptedMimes),
            'maxSizeKb' => $this->maxSizeKb,
            'sortable' => $this->sortable,
            'uploadUrl' => PanelPath::url('api/upload'),
            'deleteUrl' => PanelPath::url('api/media/'),
        ];
    }
}
