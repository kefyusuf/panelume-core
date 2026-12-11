<?php

declare(strict_types=1);

namespace Panelume\Dashboard;

abstract class Widget
{
    protected string $id;

    protected string $label;

    protected int $width = 1;

    protected int $height = 1;

    protected int $refreshInterval = 0;

    public function __construct(string $id, string $label)
    {
        $this->id = $id;
        $this->label = $label;
    }

    public function id(): string
    {
        return $this->id;
    }

    public function label(): string
    {
        return $this->label;
    }

    public function width(): int
    {
        return $this->width;
    }

    public function height(): int
    {
        return $this->height;
    }

    public function refreshInterval(): int
    {
        return $this->refreshInterval;
    }

    public function setRefreshInterval(int $seconds): static
    {
        $this->refreshInterval = $seconds;

        return $this;
    }

    abstract public function render(): array;
}
