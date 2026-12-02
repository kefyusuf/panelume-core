<?php

declare(strict_types=1);

namespace Panelume\Access;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Panelume\Panel\Panel;
use TypeError;

final readonly class GatePanelAccessPolicy implements PanelAccessPolicy, PanelAccessPolicyIdentity
{
    public function __construct(private string $ability = 'accessFastPanel')
    {
        if ($ability === '') {
            throw new InvalidArgumentException('Panel access Gate ability cannot be empty.');
        }
    }

    public function allows(object $actor, Panel $panel): bool
    {
        if (! $actor instanceof Authenticatable) {
            return false;
        }

        try {
            return Gate::forUser($actor)->allows($this->ability, $panel);
        } catch (TypeError) {
            return false;
        }
    }

    public function securityFingerprint(): string
    {
        return self::class.':'.$this->ability;
    }
}
