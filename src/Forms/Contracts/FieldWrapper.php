<?php

declare(strict_types=1);

namespace Panelume\Forms\Contracts;

use Panelume\Forms\Fields\Field;

interface FieldWrapper
{
    public function getWrappedField(): Field;

    public function getLocales(): array;
}
