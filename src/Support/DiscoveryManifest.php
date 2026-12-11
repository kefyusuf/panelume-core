<?php

declare(strict_types=1);

namespace Panelume\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

final class DiscoveryManifest
{
    private const VERSION = 1;

    public function load(): ?array
    {
        $path = $this->path();
        if (! is_file($path)) {
            return null;
        }

        try {
            $data = require $path;
            if (! is_array($data) || ($data['version'] ?? null) !== self::VERSION
                || ! is_array($data['resources']['classes'] ?? null) || ! is_array($data['resources']['yaml'] ?? null)
                || ! is_array($data['pages'] ?? null) || ! is_array($data['plugins'] ?? null)) {
                throw new RuntimeException('Unsupported Panelume discovery manifest.');
            }

            return $data;
        } catch (Throwable $exception) {
            Log::warning('fastpanel.discovery.manifest_failed', ['exception' => $exception]);

            return null;
        }
    }

    public function write(array $resources, array $pages, array $plugins): void
    {
        $path = $this->path();
        $data = ['version' => self::VERSION, 'resources' => $resources, 'pages' => $pages, 'plugins' => $plugins];

        File::ensureDirectoryExists(dirname($path));
        File::replace($path, "<?php\n\nreturn ".var_export($data, true).";\n");
    }

    public function clear(): void
    {
        $path = $this->path();
        if (is_file($path) && ! File::delete($path)) {
            throw new RuntimeException('Unable to clear the Panelume discovery manifest.');
        }
    }

    private function path(): string
    {
        return app()->bootstrapPath('cache/fastpanel.php');
    }
}
