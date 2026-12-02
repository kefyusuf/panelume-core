<?php

declare(strict_types=1);

namespace Panelume\Support;

class AssetManager
{
    private string $baseUrl;

    public function __construct(?string $baseUrl = null)
    {
        $this->baseUrl = $baseUrl ?? $this->resolveBaseUrl();
    }

    public function assetUrl(string $path): string
    {
        return rtrim($this->baseUrl, '/').'/'.ltrim($path, '/');
    }

    public function scriptTag(string $path): string
    {
        $url = $this->assetUrl($path);

        return "<script type=\"module\" src=\"{$url}\"></script>";
    }

    private function resolveBaseUrl(): string
    {
        if ($this->isDevEnvironment()) {
            return config('fastpanel.vite_dev_url', 'http://localhost:5173');
        }

        return config('fastpanel.asset_url', '/vendor/fastpanel');
    }

    private function isDevEnvironment(): bool
    {
        return app()->environment('local') && file_exists(public_path('hot'));
    }
}
