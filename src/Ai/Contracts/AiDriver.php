<?php

declare(strict_types=1);

namespace Panelume\Ai\Contracts;

interface AiDriver
{
    public function generate(string $prompt, array $context = []): string;

    public function stream(string $prompt, array $context = []): iterable;

    public function name(): string;
}
