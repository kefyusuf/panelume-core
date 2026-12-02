<?php

declare(strict_types=1);

namespace Panelume\Actions\Results;

class ActionResult
{
    public function __construct(
        public readonly bool $success,
        public readonly string $message = '',
        public readonly ?string $jobId = null,
        public readonly array $data = [],
    ) {}

    public static function success(string $message = 'Action completed.', array $data = []): self
    {
        return new self(true, $message, null, $data);
    }

    public static function error(string $message = 'An error occurred.'): self
    {
        return new self(false, $message);
    }

    public static function queued(string $jobId, string $message = 'Job queued.'): self
    {
        return new self(true, $message, $jobId);
    }
}
