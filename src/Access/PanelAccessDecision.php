<?php

declare(strict_types=1);

namespace Panelume\Access;

use InvalidArgumentException;

final readonly class PanelAccessDecision
{
    private const ALLOW = 'allow';

    private const AUTHENTICATION_REQUIRED = 'authentication_required';

    private const PANEL_ACCESS_DENIED = 'panel_access_denied';

    private const OPERATION_FORBIDDEN = 'operation_forbidden';

    private function __construct(
        private string $outcome,
        private ?object $actor,
        private string $internalReason,
    ) {
        if ($internalReason === '') {
            throw new InvalidArgumentException('Panel access decisions require an internal reason.');
        }
    }

    public static function allow(?object $actor, string $internalReason): self
    {
        return new self(self::ALLOW, $actor, $internalReason);
    }

    public static function authenticationRequired(string $internalReason): self
    {
        return new self(self::AUTHENTICATION_REQUIRED, null, $internalReason);
    }

    public static function panelAccessDenied(string $internalReason): self
    {
        return new self(self::PANEL_ACCESS_DENIED, null, $internalReason);
    }

    public static function operationForbidden(string $internalReason): self
    {
        return new self(self::OPERATION_FORBIDDEN, null, $internalReason);
    }

    public function outcome(): string
    {
        return $this->outcome;
    }

    public function actor(): ?object
    {
        return $this->actor;
    }

    public function internalReason(): string
    {
        return $this->internalReason;
    }

    public function isAllowed(): bool
    {
        return $this->outcome === self::ALLOW;
    }
}
