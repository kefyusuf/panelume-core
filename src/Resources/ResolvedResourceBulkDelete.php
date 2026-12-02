<?php

declare(strict_types=1);

namespace Panelume\Resources;

class ResolvedResourceBulkDelete
{
    public function __construct(
        public readonly bool $success,
        public readonly int $deleted,
    ) {}

    /**
     * @return array{success: bool, deleted: int}
     */
    public function toArray(): array
    {
        return [
            'success' => $this->success,
            'deleted' => $this->deleted,
        ];
    }
}
