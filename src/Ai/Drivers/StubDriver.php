<?php

declare(strict_types=1);

namespace Panelume\Ai\Drivers;

use Panelume\Ai\Contracts\AiDriver;

/**
 * Deterministic offline driver for development and browser tests. Streams
 * a handful of canned chunks with no network access, so the AI surface can
 * be exercised without credentials or internet.
 *
 * Enable with FASTPANEL_AI_DRIVER=stub.
 */
class StubDriver implements AiDriver
{
    private const CANNED = 'This is a deterministic stub response generated offline.';

    public function generate(string $prompt, array $context = []): string
    {
        return self::CANNED;
    }

    public function stream(string $prompt, array $context = []): iterable
    {
        $words = str_word_count($prompt, 1);

        yield 'Stub: ';

        foreach (array_slice($words, 0, 6) ?: ['(empty prompt)'] as $word) {
            usleep(20_000);
            yield $word.' ';
        }

        yield "\n".self::CANNED;
    }

    public function name(): string
    {
        return 'stub';
    }
}
