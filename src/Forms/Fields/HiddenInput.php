<?php

declare(strict_types=1);

namespace Panelume\Forms\Fields;

class HiddenInput extends Field
{
    protected function fieldType(): string
    {
        return 'hidden';
    }
}
