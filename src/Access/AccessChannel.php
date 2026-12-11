<?php

declare(strict_types=1);

namespace Panelume\Access;

enum AccessChannel: string
{
    case WebSession = 'web';
    case HeadlessToken = 'headless';
}
