<?php

declare(strict_types=1);

namespace Panelume\Tables\Columns;

class ImageColumn extends Column
{
    private bool $circular = false;

    private bool $stacked = false;

    private int $imageWidth = 40;

    private int $imageHeight = 40;

    private ?string $defaultImageUrl = null;

    public function circular(bool $circular = true): static
    {
        $this->circular = $circular;

        return $this;
    }

    public function stacked(bool $stacked = true): static
    {
        $this->stacked = $stacked;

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

    public function defaultImageUrl(?string $url): static
    {
        $this->defaultImageUrl = $url;

        return $this;
    }

    protected function type(): string
    {
        return 'image';
    }

    public function toSchema(): array
    {
        return [
            ...parent::toSchema(),
            'circular' => $this->circular,
            'stacked' => $this->stacked,
            'imageWidth' => $this->imageWidth,
            'imageHeight' => $this->imageHeight,
            'defaultImageUrl' => $this->defaultImageUrl,
        ];
    }
}
