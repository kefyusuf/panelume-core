<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

use Panelume\Support\PanelPath;

class MediaPicker extends Field
{
    private string $collection = 'default';

    private string $conversionThumb = 'thumb';

    private bool $enableConversions = true;

    private string $disk = 'public';

    private bool $multiple = false;

    public function collection(string $collection): static
    {
        $this->collection = $collection;

        return $this;
    }

    public function conversionThumb(string $name): static
    {
        $this->conversionThumb = $name;

        return $this;
    }

    public function enableConversions(bool $enable = true): static
    {
        $this->enableConversions = $enable;

        return $this;
    }

    public function disk(string $disk): static
    {
        $this->disk = $disk;

        return $this;
    }

    public function multiple(bool $multiple = true): static
    {
        $this->multiple = $multiple;

        return $this;
    }

    protected function fieldType(): string
    {
        return 'media';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'collection' => $this->collection,
            'conversionThumb' => $this->conversionThumb,
            'enableConversions' => $this->enableConversions,
            'disk' => $this->disk,
            'multiple' => $this->multiple,
            'uploadUrl' => PanelPath::url('api/upload'),
            'deleteUrl' => PanelPath::url('api/media/'),
            'libraryUrl' => PanelPath::url('api/media'),
        ];
    }
}
