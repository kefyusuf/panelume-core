<?php

declare(strict_types=1);

namespace Panelume\Access;

interface PanelAccessPolicyIdentity
{
    public function securityFingerprint(): string;
}
