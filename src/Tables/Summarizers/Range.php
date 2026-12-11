<?php

declare(strict_types=1);

namespace Panelume\Tables\Summarizers;

class Range extends Summarizer
{
    public static function make(): static
    {
        return new static;
    }

    public function type(): string
    {
        return 'range';
    }
}
