<?php

declare(strict_types=1);

namespace Panelume\Resources;

use RuntimeException;

class InlineFieldUpdateException extends RuntimeException
{
    /**
     * @param  array<string, array<int, string>>  $errors
     */
    public function __construct(
        string $message,
        public readonly array $errors,
        public readonly ?ResolvedResourceConflictCheck $conflict = null,
    ) {
        parent::__construct($message);
    }
}
