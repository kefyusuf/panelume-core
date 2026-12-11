<?php

declare(strict_types=1);

namespace Panelume\Infolists\Entries;

class ImageEntry extends Entry
{
    private bool $circular = false;

    private ?int $imageWidth = null;

    private ?int $imageHeight = null;

    private ?int $imageSize = null;

    private ?string $defaultImageUrl = null;

    private bool $stacked = false;

    private int $stackedRing = 3;

    public function circular(bool $circular = true): static
    {
        $this->circular = $circular;

        return $this;
    }

    public function imageWidth(int $width): static
    {
        $this->imageWidth = $width;

        return $this;
    }

    public function imageHeight(int $height): static
    {
        $this->imageHeight = $height;

        return $this;
    }

    public function imageSize(int $size): static
    {
        $this->imageSize = $size;

        return $this;
    }

    public function defaultImageUrl(string $url): static
    {
        $this->defaultImageUrl = $url;

        return $this;
    }

    public function stacked(bool $stacked = true): static
    {
        $this->stacked = $stacked;

        return $this;
    }

    public function ring(int $ring): static
    {
        $this->stackedRing = $ring;

        return $this;
    }

    protected function type(): string
    {
        return 'image';
    }

    public function toSchema(): array
    {
        $schema = parent::toSchema();
        if (empty($schema)) {
            return $schema;
        }

        $schema['circular'] = $this->circular;
        $schema['stacked'] = $this->stacked;
        $schema['stackedRing'] = $this->stackedRing;

        if ($this->imageWidth !== null) {
            $schema['imageWidth'] = $this->imageWidth;
        }
        if ($this->imageHeight !== null) {
            $schema['imageHeight'] = $this->imageHeight;
        }
        if ($this->imageSize !== null) {
            $schema['imageSize'] = $this->imageSize;
        }
        if ($this->defaultImageUrl !== null) {
            $schema['defaultImageUrl'] = $this->defaultImageUrl;
        }

        return $schema;
    }
}
