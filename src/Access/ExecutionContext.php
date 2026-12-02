<?php

declare(strict_types=1);

namespace Panelume\Access;

use Panelume\Panel\Panel;

final readonly class ExecutionContext
{
    private function __construct(
        public Panel $panel,
        public AccessChannel $channel,
        public ?object $actor,
        public ?string $guard,
        public PanelOperation $operation,
        public PanelAccessDecision $decision,
    ) {}

    public static function fromAllowedDecision(
        Panel $panel,
        AccessChannel $channel,
        ?object $actor,
        ?string $guard,
        PanelOperation $operation,
        PanelAccessDecision $decision,
    ): self {
        if (! $decision->isAllowed()) {
            throw new ExecutionContextInvariantException('Denied panel access decisions cannot create an execution context.');
        }

        if ($decision->actor() !== $actor) {
            throw new ExecutionContextInvariantException('Execution context actor must be identical to the allowed decision actor.');
        }

        if (($actor === null) !== ($guard === null)) {
            throw new ExecutionContextInvariantException('Execution context actor and guard presence must agree.');
        }

        return new self($panel, $channel, $actor, $guard, $operation, $decision);
    }
}
