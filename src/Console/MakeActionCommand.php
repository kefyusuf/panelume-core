<?php

declare(strict_types=1);

namespace Panelume\Console;

class MakeActionCommand extends MakePanelumeClassCommand
{
    protected $signature = 'panelume:make-action
        {name : PHP class name}
        {--force : Overwrite the existing class}';

    protected $description = 'Scaffold a Panelume action class';

    protected $type = 'Action';

    protected string $suffix = 'Action';

    protected string $directory = 'Actions';

    protected string $stub = 'action';
}
