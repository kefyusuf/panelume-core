<?php

declare(strict_types=1);

namespace Panelume\Pages;

class PageRegistry
{
    private array $pages = [];

    public function register(Page $page): void
    {
        $this->pages[$page->getSlug()] = $page;
    }

    public function findBySlug(string $slug): ?Page
    {
        return $this->pages[$slug] ?? null;
    }

    public function all(): array
    {
        return array_values($this->pages);
    }

    public function clear(): void
    {
        $this->pages = [];
    }
}
