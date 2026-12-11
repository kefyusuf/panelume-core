<?php

declare(strict_types=1);

namespace Panelume\Contracts;

interface ProvidesConfig
{
    /**
     * @return list<array{name: string, type: string, label: string, required?: bool, default?: mixed, hint?: string, options?: array<string, string>}>
     */
    public function configSchema(): array;

    /** Stable revision of the contribution shape; bump when schema changes. */
    public function configRevision(): string;
}
