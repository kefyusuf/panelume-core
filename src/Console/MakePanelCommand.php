<?php

declare(strict_types=1);

namespace Panelume\Console;

class MakePanelCommand extends MakePanelumeClassCommand
{
    protected $signature = 'panelume:make-panel
        {name : PHP class name}
        {--force : Overwrite the existing class}';

    protected $description = 'Scaffold a Panelume panel class';

    protected $type = 'Panel';

    protected string $suffix = 'Panel';

    protected string $directory = 'Panels';

    protected string $stub = 'panel';
}
