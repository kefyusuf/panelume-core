<?php

declare(strict_types=1);

namespace Panelume\Access;

use InvalidArgumentException;

final readonly class PanelAuthenticationResult
{
    private const AUTHENTICATED = 'authenticated';

    private const ABSENT = 'absent';

    private const FAILED_EXPLICIT = 'failed_explicit';

    private const FAILED_AMBIENT = 'failed_ambient';

    private const EXPLICIT_FAILURE_STATES = [
        PanelAuthenticator::MALFORMED,
        PanelAuthenticator::INVALID,
        PanelAuthenticator::EXPIRED,
        PanelAuthenticator::REVOKED,
    ];

    private const AMBIENT_FAILURE_STATES = [
        PanelAuthenticator::LOGGED_OUT,
    ];

    private function __construct(
        private AccessChannel $channel,
        private string $kind,
        private string $credentialState,
        private ?object $actor,
        private ?string $guard,
    ) {}

    public static function authenticated(AccessChannel $channel, object $actor, string $guard): self
    {
        self::assertGuard($guard);

        return new self(
            channel: $channel,
            kind: self::AUTHENTICATED,
            credentialState: PanelAuthenticator::VALID,
            actor: $actor,
            guard: $guard,
        );
    }

    public static function absent(AccessChannel $channel): self
    {
        return new self(
            channel: $channel,
            kind: self::ABSENT,
            credentialState: PanelAuthenticator::ABSENT,
            actor: null,
            guard: null,
        );
    }

    public static function failedExplicit(AccessChannel $channel, string $state, string $guard): self
    {
        self::assertFailureState($state, self::EXPLICIT_FAILURE_STATES, 'explicit');
        self::assertGuard($guard);

        return new self(
            channel: $channel,
            kind: self::FAILED_EXPLICIT,
            credentialState: $state,
            actor: null,
            guard: $guard,
        );
    }

    public static function failedAmbient(AccessChannel $channel, string $state, ?string $guard): self
    {
        self::assertFailureState($state, self::AMBIENT_FAILURE_STATES, 'ambient');

        if ($guard !== null) {
            self::assertGuard($guard);
        }

        return new self(
            channel: $channel,
            kind: self::FAILED_AMBIENT,
            credentialState: $state,
            actor: null,
            guard: $guard,
        );
    }

    public function channel(): AccessChannel
    {
        return $this->channel;
    }

    public function credentialState(): string
    {
        return $this->credentialState;
    }

    public function actor(): ?object
    {
        return $this->actor;
    }

    public function guard(): ?string
    {
        return $this->guard;
    }

    public function isAuthenticated(): bool
    {
        return $this->kind === self::AUTHENTICATED;
    }

    public function isTerminalExplicitFailure(): bool
    {
        return $this->kind === self::FAILED_EXPLICIT;
    }

    public function isPublicEligible(): bool
    {
        return $this->kind === self::ABSENT || $this->kind === self::FAILED_AMBIENT;
    }

    /**
     * @param  list<string>  $allowedStates
     */
    private static function assertFailureState(string $state, array $allowedStates, string $source): void
    {
        if (! in_array($state, $allowedStates, true)) {
            throw new InvalidArgumentException("Credential state [{$state}] is not an allowed {$source} failure state.");
        }
    }

    private static function assertGuard(string $guard): void
    {
        if ($guard === '') {
            throw new InvalidArgumentException('Credential guards cannot be empty.');
        }
    }
}
