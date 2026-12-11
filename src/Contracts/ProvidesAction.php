<?php

declare(strict_types=1);

namespace Panelume\Contracts;

interface ProvidesAction
{
    public function modifyAction(array $actionSchema, string $resourceSlug): array;

    /** @return list<string>|null */
    public function actionPanels(): ?array;
}
