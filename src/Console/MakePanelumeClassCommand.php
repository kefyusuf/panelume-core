<?php

declare(strict_types=1);

namespace Panelume\Console;

use Illuminate\Console\GeneratorCommand;
use Illuminate\Support\Str;

abstract class MakePanelumeClassCommand extends GeneratorCommand
{
    protected string $suffix;

    protected string $directory;

    protected string $stub;

    public function handle(): ?bool
    {
        if (! $this->isClassName((string) $this->argument('name'))) {
            $this->fail('Enter a valid PHP class name.');
        }

        if (class_basename($this->getNameInput()) === $this->suffix) {
            $this->fail('Enter a class name with a subject before the '.$this->suffix.' suffix.');
        }

        if (parent::handle() === false) {
            $this->fail('Panelume class generation failed.');
        }

        return null;
    }

    protected function isClassName(string $name): bool
    {
        $segments = explode('\\', trim(str_replace('/', '\\', $name), '\\'));
        foreach ($segments as $segment) {
            if (preg_match('/\A[A-Za-z_][A-Za-z0-9_]*\z/D', $segment) !== 1) {
                return false;
            }
        }

        return true;
    }

    protected function getNameInput(): string
    {
        $name = str_replace('/', '\\', parent::getNameInput());

        return str_ends_with($name, $this->suffix) ? $name : $name.$this->suffix;
    }

    protected function getStub(): string
    {
        return __DIR__.'/stubs/'.$this->stub.'.stub';
    }

    protected function getDefaultNamespace($rootNamespace): string
    {
        return $rootNamespace.'\Panelume\\'.$this->directory;
    }

    protected function buildClass($name): string
    {
        $subject = Str::beforeLast(class_basename($name), $this->suffix);

        return strtr(parent::buildClass($name), [
            '{{ slug }}' => Str::kebab($subject),
            '{{ relation }}' => Str::camel($subject),
            '{{ label }}' => Str::headline($subject),
        ]);
    }
}
