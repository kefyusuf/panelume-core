<?php

declare(strict_types=1);

namespace Panelume\Support\Filament;

use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;

final class ImportAnalyzer
{
    public function __construct(
        private ?Parser $parser = null,
        private ?Emitter $emitter = null,
    ) {
        $this->parser ??= new Parser;
        $this->emitter ??= new Emitter;
    }

    /**
     * @return array{
     *     parsed: array{ast: array<int, mixed>, errors: list<string>, path: string, relativePath: string, source: string},
     *     resource: array<string, mixed>,
     *     code: string,
     *     report: ImportReport
     * }
     */
    public function analyze(string $path): array
    {
        $parsed = $this->parser->parseFile($path);
        $visitor = new Visitor($parsed['source'], $parsed['path'], $parsed['relativePath']);
        $traverser = new NodeTraverser(new NameResolver, $visitor);
        $traverser->traverse($parsed['ast']);

        $result = $this->emitter->emit($visitor->data());

        return [
            'parsed' => $parsed,
            'resource' => $visitor->data(),
            'code' => $result['code'],
            'report' => $result['report'],
        ];
    }
}
