<?php

declare(strict_types=1);

namespace Panelume\Access;

use Closure;
use InvalidArgumentException;

final class PanelAuthenticator
{
    public const ABSENT = 'absent';

    public const MALFORMED = 'malformed';

    public const INVALID = 'invalid';

    public const EXPIRED = 'expired';

    public const REVOKED = 'revoked';

    public const LOGGED_OUT = 'logged_out';

    public const VALID = 'valid';

    private const STATES = [
        self::ABSENT,
        self::MALFORMED,
        self::INVALID,
        self::EXPIRED,
        self::REVOKED,
        self::LOGGED_OUT,
        self::VALID,
    ];

    /**
     * @param  Closure(): mixed|null  $ambientProbe
     */
    public function authenticate(
        AccessChannel $channel,
        string $explicitState = self::ABSENT,
        ?object $explicitActor = null,
        ?string $explicitGuard = null,
        bool $ambientFallbackAllowed = false,
        ?Closure $ambientProbe = null,
    ): PanelAuthenticationResult {
        $this->assertAttempt($explicitState, $explicitActor, $explicitGuard);

        if ($explicitState !== self::ABSENT) {
            if ($explicitState === self::VALID) {
                if ($explicitActor === null || $explicitGuard === null) {
                    throw new InvalidArgumentException('Valid credentials require an actor and guard.');
                }

                return PanelAuthenticationResult::authenticated($channel, $explicitActor, $explicitGuard);
            }

            if ($explicitGuard === null) {
                throw new InvalidArgumentException('Explicit credential failures require a selected guard.');
            }

            return PanelAuthenticationResult::failedExplicit($channel, $explicitState, $explicitGuard);
        }

        if (! $ambientFallbackAllowed || $ambientProbe === null) {
            return PanelAuthenticationResult::absent($channel);
        }

        $ambient = $ambientProbe();
        if (! is_array($ambient)
            || ! array_key_exists('state', $ambient)
            || ! array_key_exists('actor', $ambient)
            || ! array_key_exists('guard', $ambient)
            || ! is_string($ambient['state'])
            || ($ambient['actor'] !== null && ! is_object($ambient['actor']))
            || ($ambient['guard'] !== null && ! is_string($ambient['guard']))) {
            throw new InvalidArgumentException('Ambient credential probe returned an invalid result.');
        }

        $state = $ambient['state'];
        $actor = $ambient['actor'];
        $guard = $ambient['guard'];

        $this->assertAttempt($state, $actor, $guard);

        if ($state === self::VALID) {
            if ($actor === null || $guard === null) {
                throw new InvalidArgumentException('Valid ambient credentials require an actor and guard.');
            }

            return PanelAuthenticationResult::authenticated($channel, $actor, $guard);
        }

        if ($state === self::ABSENT) {
            return PanelAuthenticationResult::absent($channel);
        }

        return PanelAuthenticationResult::failedAmbient($channel, $state, $guard);
    }

    private function assertAttempt(string $state, ?object $actor, ?string $guard): void
    {
        if (! in_array($state, self::STATES, true)) {
            throw new InvalidArgumentException("Unknown credential state [{$state}].");
        }

        if ($state === self::VALID && ($actor === null || $guard === null || $guard === '')) {
            throw new InvalidArgumentException('Valid credentials require an actor and guard.');
        }

        if ($state === self::ABSENT && ($actor !== null || $guard !== null)) {
            throw new InvalidArgumentException('Absent credentials cannot carry an actor or guard.');
        }

        if ($state !== self::VALID && $state !== self::ABSENT && $actor !== null) {
            throw new InvalidArgumentException('Failed credentials cannot carry an actor.');
        }

        if ($guard === '') {
            throw new InvalidArgumentException('Credential guards cannot be empty.');
        }
    }
}
