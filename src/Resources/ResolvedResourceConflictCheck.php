<?php

declare(strict_types=1);

namespace Panelume\Resources;

class ResolvedResourceConflictCheck
{
    /**
     * @param  list<string|null>  $conflictingFields
     */
    public function __construct(
        public readonly bool $conflict,
        public readonly ?string $currentVersion,
        public readonly array $conflictingFields = [],
        public readonly ?string $message = null,
    ) {}

    public function statusCode(): int
    {
        return $this->conflict ? 409 : 200;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = [
            'conflict' => $this->conflict,
            'current_version' => $this->currentVersion,
        ];

        if ($this->conflict) {
            $payload['message'] = $this->message ?? 'This record was modified by another user.';
            $payload['conflicting_fields'] = $this->conflictingFields;
        }

        return $payload;
    }
}
