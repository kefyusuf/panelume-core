<?php

declare(strict_types=1);

namespace Panelume\Console;

class MakeRelationManagerCommand extends MakePanelumeClassCommand
{
    protected $signature = 'panelume:make-relation-manager
        {name : PHP class name}
        {--force : Overwrite the existing class}';

    protected $description = 'Scaffold a Panelume relation manager class';

    protected $type = 'RelationManager';

    protected string $suffix = 'RelationManager';

    protected string $directory = 'RelationManagers';

    protected string $stub = 'relation-manager';
}
