<?php

declare(strict_types=1);

namespace Panelume\Actions;

use Panelume\Actions\Results\ActionResult;

class ActionExecutor
{
    public function execute(callable $handler): ActionResult
    {
        try {
            $result = $handler();

            if ($result instanceof ActionResult) {
                return $result;
            }

            return ActionResult::success('Action completed.');
        } catch (\Throwable $e) {
            return ActionResult::error($e->getMessage());
        }
    }

    /** @param mixed $record */
    public function executeAction(Action $action, $record, callable $handler): ActionResult
    {
        if ($action->isOptimistic()) {
            return $this->execute($handler);
        }

        return $this->execute($handler);
    }
}
