<?php

declare(strict_types=1);

namespace Panelume\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Panelume\Pages\Page;
use Panelume\Pages\PageRegistry;

class PageDiscovery
{
    public function __construct(
        private PageRegistry $registry,
        private AppClassLocator $locator
    ) {}

    /** @param list<string>|null $classes */
    public function discover(?array $classes = null): void
    {
        $this->discoverFromConfig();
        foreach ($classes ?? $this->scan() as $class) {
            $this->registerClass($class);
        }
    }

    private function discoverFromConfig(): void
    {
        $classes = config('fastpanel.pages', []);
        if (!is_array($classes)) {
            return;
        }

        foreach ($classes as $class) {
            $this->registerClass($class);
        }
    }

    /** @return list<string> */
    public function scan(): array
    {
        $directory = app_path('Panelume/Pages');
        if (! File::isDirectory($directory)) {
            return [];
        }

        $classes = [];
        foreach (File::files($directory) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $class = $this->locator->resolveSubclassFromFile($file, Page::class);
            if ($class !== null) {
                $classes[] = $class;
            }
        }

        return $classes;
    }

    private function registerClass(string $class): void
    {
        if (!class_exists($class) || !is_subclass_of($class, Page::class)) {
            return;
        }

        try {
            $this->registry->register(app($class));
        } catch (\Throwable $exception) {
            Log::warning('fastpanel.discovery.page_failed', ['class' => $class, 'exception' => $exception]);
        }
    }
}
