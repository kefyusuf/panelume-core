<?php

declare(strict_types=1);

namespace Panelume\Resources;

use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

class ResourceConflictCheckHandler
{
    public function check(Resource $resource, Model $record, ?string $expectedVersion): ResolvedResourceConflictCheck
    {
        $versionField = $resource->versionField();
        $version = $versionField !== null ? $record->getAttribute($versionField) : null;
        $latestVersion = match (true) {
            $version instanceof DateTimeInterface => $version->format(
                $version->format('u') === '000000' ? DATE_ATOM : 'Y-m-d\TH:i:s.uP',
            ),
            is_int($version), is_string($version) => (string) $version,
            default => null,
        };

        if ($expectedVersion !== null && $expectedVersion !== '' && $latestVersion !== null
            && $expectedVersion !== $latestVersion && ! $this->matchesInstant($version, $expectedVersion)) {
            return new ResolvedResourceConflictCheck(
                conflict: true,
                currentVersion: $latestVersion,
                conflictingFields: [$versionField],
                message: 'This record was modified by another user.',
            );
        }

        return new ResolvedResourceConflictCheck(
            conflict: false,
            currentVersion: $latestVersion,
        );
    }

    private function matchesInstant(mixed $version, string $expected): bool
    {
        if (! $version instanceof DateTimeInterface || str_contains($expected, "\0")) {
            return false;
        }

        $format = str_contains($expected, '.') ? '!Y-m-d\TH:i:s.uP' : '!Y-m-d\TH:i:sP';
        $parsed = DateTimeImmutable::createFromFormat($format, $expected);
        $errors = DateTimeImmutable::getLastErrors();

        return $parsed !== false && $errors === false && $parsed->format('U.u') === $version->format('U.u');
    }
}
