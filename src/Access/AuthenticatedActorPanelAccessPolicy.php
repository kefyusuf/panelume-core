<?php

declare(strict_types=1);

namespace Panelume\Access;

use Illuminate\Contracts\Auth\Authenticatable;
use Panelume\Panel\Panel;

final readonly class AuthenticatedActorPanelAccessPolicy implements PanelAccessPolicy, PanelAccessPolicyIdentity
{
    public function allows(object $actor, Panel $panel): bool
    {
        return $actor instanceof Authenticatable;
    }

    public function securityFingerprint(): string
    {
        return self::class;
    }
}
