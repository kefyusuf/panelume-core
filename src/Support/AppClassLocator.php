<?php

declare(strict_types=1);

namespace Panelume\Support;

use Illuminate\Support\Facades\Log;
use Throwable;

class AppClassLocator
{
    public function resolveSubclassFromFile(\SplFileInfo $file, string $baseClass): ?string
    {
        $path = $file->getRealPath() ?: $file->getPathname();
        $appPath = app_path();

        if (!str_starts_with($path, $appPath)) {
            return null;
        }

        $relativePath = ltrim(substr($path, strlen($appPath)), '\\/');
        $relativePath = preg_replace('/\.php$/', '', $relativePath);
        $relativePath = str_replace(['/', '\\'], '\\', (string) $relativePath);

        $class = trim(app()->getNamespace(), '\\').'\\'.$relativePath;

        try {
            return class_exists($class) && is_subclass_of($class, $baseClass) ? $class : null;
        } catch (Throwable $exception) {
            Log::warning('fastpanel.discovery.class_failed', ['class' => $class, 'exception' => $exception]);

            return null;
        }
    }
}
