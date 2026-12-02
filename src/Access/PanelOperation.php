<?php

declare(strict_types=1);

namespace Panelume\Access;

use InvalidArgumentException;

final readonly class PanelOperation
{
    private const CONTROL_PATTERN = '/[\x00-\x1F\x7F]/';

    private const SEGMENT_PATTERN = '/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/D';

    private function __construct(private string $key) {}

    public static function core(string $family, string $verb): self
    {
        return self::create("panel.{$family}.{$verb}");
    }

    public static function resource(string $resourceSlug, string $verb): self
    {
        return self::create("resource.{$resourceSlug}.{$verb}");
    }

    public static function relation(
        string $resourceSlug,
        string $relationKey,
        string $verb,
    ): self {
        return self::create("resource.{$resourceSlug}.relation.{$relationKey}.{$verb}");
    }

    public static function action(string $resourceSlug, string $actionKey, string $verb = 'execute'): self
    {
        return self::create("resource.{$resourceSlug}.action.{$actionKey}.{$verb}");
    }

    public static function assertCanonicalKey(string $key): void
    {
        if (preg_match(self::CONTROL_PATTERN, $key) === 1) {
            throw new InvalidArgumentException('Invalid panel operation key.');
        }

        $segments = explode('.', $key);

        if (! self::hasCanonicalShape($segments)) {
            throw new InvalidArgumentException('Invalid panel operation key.');
        }

        foreach ($segments as $segment) {
            if (preg_match(self::SEGMENT_PATTERN, $segment) !== 1) {
                throw new InvalidArgumentException('Invalid panel operation key.');
            }
        }
    }

    private static function create(string $key): self
    {
        self::assertCanonicalKey($key);

        return new self($key);
    }

    public function canonicalKey(): string
    {
        return $this->key;
    }

    public function __toString(): string
    {
        return $this->key;
    }

    /**
     * @param  list<string>  $segments
     */
    private static function hasCanonicalShape(array $segments): bool
    {
        if (count($segments) === 3) {
            return $segments[0] === 'panel'
                || ($segments[0] === 'resource' && ! in_array($segments[2], ['relation', 'action'], true));
        }

        if (count($segments) !== 5 || $segments[0] !== 'resource') {
            return false;
        }

        return $segments[2] === 'relation'
            || ($segments[2] === 'action' && in_array($segments[4], ['execute', 'prepare'], true));
    }
}
