<?php

declare(strict_types=1);

namespace Panelume\Console;

class MakeWidgetCommand extends MakePanelumeClassCommand
{
    protected $signature = 'panelume:make-widget
        {name : PHP class name}
        {--force : Overwrite the existing class}';

    protected $description = 'Scaffold a Panelume widget class';

    protected $type = 'Widget';

    protected string $suffix = 'Widget';

    protected string $directory = 'Widgets';

    protected string $stub = 'widget';
}
