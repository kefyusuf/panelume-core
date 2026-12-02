<?php

declare(strict_types=1);

namespace Panelume\Console;

use Illuminate\Support\Str;

class MakeResourceCommand extends MakePanelumeClassCommand
{
    protected $signature = 'panelume:make-resource
        {name : PHP class name}
        {--force : Overwrite the existing class}
        {--model= : Eloquent model class or name}';

    protected $description = 'Scaffold a Panelume resource class';

    protected $type = 'Resource';

    protected string $suffix = 'Resource';

    protected string $directory = 'Resources';

    protected string $stub = 'resource';

    public function handle(): ?bool
    {
        $model = $this->option('model');
        if (is_string($model) && $model !== '' && ! $this->isClassName($model)) {
            $this->fail('Enter a valid PHP model class name.');
        }

        return parent::handle();
    }

    protected function buildClass($name): string
    {
        $model = $this->option('model') ?: Str::beforeLast(class_basename($name), 'Resource');
        $model = trim(str_replace('/', '\\', (string) $model), '\\');
        if (! str_contains($model, '\\')) {
            $model = $this->rootNamespace().'Models\\'.$model;
        }

        return str_replace('{{ model }}', '\\'.$model, parent::buildClass($name));
    }
}
