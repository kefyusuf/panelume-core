<?php

declare(strict_types=1);

namespace Panelume\Access;

final class ExecutionContextHolder
{
    private ?ExecutionContext $context = null;

    public function publish(ExecutionContext $context): void
    {
        if ($this->context !== null) {
            throw new ExecutionContextInvariantException('The Panelume execution context has already been published for this lifecycle.');
        }

        $this->context = $context;
    }

    public function hasContext(): bool
    {
        return $this->context !== null;
    }

    public function inspect(): ?ExecutionContext
    {
        return $this->context;
    }

    public function requireContext(): ExecutionContext
    {
        if ($this->context === null) {
            throw new ExecutionContextInvariantException('The Panelume execution context has not been published for this lifecycle.');
        }

        return $this->context;
    }
}
