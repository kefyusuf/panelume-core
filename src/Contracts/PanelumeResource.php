<?php

declare(strict_types=1);

namespace Panelume\Contracts;

use Panelume\Forms\Form;
use Panelume\Tables\Table;

interface PanelumeResource
{
    public function model(): string;

    public function slug(): string;

    public function navigationLabel(): string;

    public function getTable(): Table;

    public function getForm(): ?Form;

    public function actions(): array;
}
