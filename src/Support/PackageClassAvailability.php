<?php

declare(strict_types=1);

namespace Panelume\Support;

class PackageClassAvailability
{
    public function isAvailable(string $class): bool
    {
        if (!str_starts_with($class, 'Panelume\\')) {
            return class_exists($class);
        }

        $relativePath = str_replace('\\', DIRECTORY_SEPARATOR, substr($class, strlen('Panelume\\'))).'.php';

        return is_file(dirname(__DIR__).DIRECTORY_SEPARATOR.$relativePath) && class_exists($class);
    }
}
