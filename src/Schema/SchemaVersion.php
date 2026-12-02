<?php

declare(strict_types=1);

namespace Panelume\Schema;

use InvalidArgumentException;

class SchemaVersion
{
    const string VERSION = 'v1.0.0';

    private const array COMPAT = [
        '0' => 'v0.1.0',
        '1' => 'v1.0.0',
    ];

    public static function current(): string
    {
        return self::VERSION;
    }

    /**
     * Lenient resolve for internal/tooling use: empty → v1; unknown → current.
     * HTTP surfaces should use isSupported()/resolveStrict() (D-A).
     */
    public static function resolve(string $requestedVersion): string
    {
        if ($requestedVersion === '') {
            return self::VERSION;
        }

        return self::COMPAT[$requestedVersion] ?? self::VERSION;
    }

    public static function isSupported(string $requestedVersion): bool
    {
        if ($requestedVersion === '') {
            return true;
        }

        return isset(self::COMPAT[$requestedVersion]);
    }

    /**
     * @throws InvalidArgumentException when the id is not mapped (D-A reject).
     */
    public static function resolveStrict(string $requestedVersion): string
    {
        if ($requestedVersion === '') {
            return self::VERSION;
        }

        if (! isset(self::COMPAT[$requestedVersion])) {
            throw new InvalidArgumentException(
                "Unsupported Panelume schema version [{$requestedVersion}]."
            );
        }

        return self::COMPAT[$requestedVersion];
    }
}
