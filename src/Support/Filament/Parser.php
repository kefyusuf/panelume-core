<?php

declare(strict_types=1);

namespace Panelume\Support\Filament;

use PhpParser\Error;
use PhpParser\ErrorHandler\Collecting;
use PhpParser\Parser as PhpParser;
use PhpParser\ParserFactory;

final class Parser
{
    private PhpParser $parser;

    public function __construct(?PhpParser $parser = null)
    {
        $this->parser = $parser ?? (new ParserFactory)->createForNewestSupportedVersion();
    }

    /**
     * @return array{ast: array<int, mixed>, errors: list<string>, path: string, relativePath: string, source: string}
     */
    public function parseFile(string $path): array
    {
        if (!is_file($path)) {
            return [
                'ast' => [],
                'errors' => ["File not found: {$path}"],
                'path' => $path,
                'relativePath' => $this->relativePath($path),
                'source' => '',
            ];
        }

        $source = (string) file_get_contents($path);

        return $this->parseString($source, $path);
    }

    /**
     * @return array{ast: array<int, mixed>, errors: list<string>, path: string, relativePath: string, source: string}
     */
    public function parseString(string $source, string $path = 'resource.php'): array
    {
        $errors = new Collecting;

        try {
            $ast = $this->parser->parse($source, $errors) ?? [];
        } catch (Error $error) {
            $errors->handleError($error);
            $ast = [];
        }

        return [
            'ast' => $ast,
            'errors' => array_map(
                static fn (Error $error): string => $error->getMessage(),
                $errors->getErrors()
            ),
            'path' => $path,
            'relativePath' => $this->relativePath($path),
            'source' => $source,
        ];
    }

    private function relativePath(string $path): string
    {
        $normalized = str_replace('\\', '/', realpath($path) ?: $path);
        $basePath = null;

        if (function_exists('base_path')) {
            try {
                $basePath = base_path();
            } catch (\Throwable) {
                $basePath = null;
            }
        }

        $bases = array_values(array_filter([
            getcwd() ?: null,
            $basePath,
        ]));

        foreach ($bases as $base) {
            $base = rtrim(str_replace('\\', '/', $base), '/');

            if ($base !== '' && str_starts_with($normalized, $base.'/')) {
                return ltrim(substr($normalized, strlen($base)), '/');
            }
        }

        return $normalized;
    }
}
