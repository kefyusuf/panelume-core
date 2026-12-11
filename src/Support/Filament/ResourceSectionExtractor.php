<?php

declare(strict_types=1);

namespace Panelume\Support\Filament;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;
use PhpParser\PrettyPrinter\Standard;

final class ResourceSectionExtractor
{
    private Standard $printer;

    public function __construct(private readonly string $source)
    {
        $this->printer = new Standard;
    }

    /**
     * @return array<string, mixed>
     */
    public function extractTableSection(Stmt\ClassMethod $method): array
    {
        $expr = $this->extractReturnExpr($method);
        $chain = $expr instanceof Expr ? $this->extractChain($expr) : [];

        return [
            'chain' => $chain,
            'columns' => $this->componentsForChain($chain, 'columns', 'column'),
            'filters' => $this->componentsForChain($chain, 'filters', 'filter'),
            'actions' => $this->componentsForChain($chain, 'actions', 'action'),
            'headerActions' => $this->componentsForChain($chain, 'headerActions', 'action'),
            'bulkActions' => $this->componentsForChain($chain, 'bulkActions', 'action'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function extractFormSection(Stmt\ClassMethod $method): array
    {
        $expr = $this->extractReturnExpr($method);
        $chain = $expr instanceof Expr ? $this->extractChain($expr) : [];

        return [
            'chain' => $chain,
            'components' => array_merge(
                $this->componentsForChain($chain, 'schema', 'field'),
                $this->componentsForChain($chain, 'fields', 'field')
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function extractInfolistSection(Stmt\ClassMethod $method): array
    {
        $expr = $this->extractReturnExpr($method);
        $chain = $expr instanceof Expr ? $this->extractChain($expr) : [];

        return [
            'chain' => $chain,
            'entries' => array_merge(
                $this->componentsForChain($chain, 'schema', 'entry'),
                $this->componentsForChain($chain, 'entries', 'entry')
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function normalizeExpr(Expr $expr): array
    {
        if ($expr instanceof Scalar\String_) {
            return ['type' => 'string', 'value' => $expr->value];
        }

        if ($expr instanceof Scalar\LNumber) {
            return ['type' => 'int', 'value' => $expr->value];
        }

        if ($expr instanceof Scalar\DNumber) {
            return ['type' => 'float', 'value' => $expr->value];
        }

        if ($expr instanceof Expr\ConstFetch) {
            $name = strtolower($expr->name->toString());

            return match ($name) {
                'true' => ['type' => 'bool', 'value' => true],
                'false' => ['type' => 'bool', 'value' => false],
                'null' => ['type' => 'null', 'value' => null],
                default => ['type' => 'const', 'value' => $expr->name->toString()],
            };
        }

        if ($expr instanceof Expr\Array_) {
            $items = [];

            foreach ($expr->items as $item) {
                $items[] = [
                    'key' => $item->key instanceof Expr ? $this->normalizeExpr($item->key) : null,
                    'value' => $this->normalizeExpr($item->value),
                ];
            }

            return ['type' => 'array', 'items' => $items];
        }

        if ($expr instanceof Expr\Closure || $expr instanceof Expr\ArrowFunction) {
            return [
                'type' => 'closure',
                'line' => $expr->getStartLine(),
                'snippet' => $this->extractSnippet($expr),
            ];
        }

        if ($expr instanceof Expr\ClassConstFetch && $expr->name instanceof Identifier && $expr->name->toString() === 'class') {
            $class = $this->resolvedClassName($expr->class);

            return [
                'type' => 'class_const',
                'value' => $class.'::class',
                'class' => $class,
            ];
        }

        return [
            'type' => 'code',
            'value' => $this->printer->prettyPrintExpr($expr),
        ];
    }

    public function countReturnedArrayItems(Stmt\ClassMethod $method): int
    {
        $expr = $this->extractReturnExpr($method);

        if (!$expr instanceof Expr\Array_) {
            return 1;
        }

        return max(1, count($expr->items));
    }

    /**
     * @param  array<int, array<string, mixed>>  $chain
     * @return array<int, array<string, mixed>>
     */
    private function componentsForChain(array $chain, string $containerMethod, string $kind): array
    {
        $components = [];

        foreach ($chain as $call) {
            if (($call['method'] ?? null) !== $containerMethod) {
                continue;
            }

            $args = $call['args'] ?? [];
            $firstArg = $args[0]['node'] ?? null;

            if (!$firstArg instanceof Expr\Array_) {
                continue;
            }

            foreach ($firstArg->items as $item) {
                $component = $this->extractComponent($item->value, $kind, $containerMethod);

                if ($component !== null) {
                    $components[] = $component;
                }
            }
        }

        return $components;
    }

    private function extractReturnExpr(Stmt\ClassMethod $method): ?Expr
    {
        if ($method->stmts === null) {
            return null;
        }

        foreach ($method->stmts as $statement) {
            if ($statement instanceof Stmt\Return_ && $statement->expr instanceof Expr) {
                return $statement->expr;
            }
        }

        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function extractChain(Expr $expr): array
    {
        if ($expr instanceof Expr\MethodCall || $expr instanceof Expr\NullsafeMethodCall) {
            $chain = $this->extractChain($expr->var);
            $chain[] = [
                'type' => 'method',
                'method' => $expr->name instanceof Identifier ? $expr->name->toString() : $this->printer->prettyPrintExpr($expr->name),
                'args' => $this->normalizeArgs($expr->args),
                'line' => $expr->getStartLine(),
            ];

            return $chain;
        }

        if ($expr instanceof Expr\StaticCall) {
            return [[
                'type' => 'static',
                'class' => $this->shortClassName($expr->class),
                'resolvedClass' => $this->resolvedClassName($expr->class),
                'method' => $expr->name instanceof Identifier ? $expr->name->toString() : $this->printer->prettyPrintExpr($expr->name),
                'args' => $this->normalizeArgs($expr->args),
                'line' => $expr->getStartLine(),
            ]];
        }

        return [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function normalizeArgs(array $args): array
    {
        return array_map(function (Arg $arg): array {
            return [
                'name' => $arg->name instanceof Identifier ? $arg->name->toString() : null,
                'value' => $this->normalizeExpr($arg->value),
                'node' => $arg->value,
            ];
        }, $args);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function extractComponent(Expr $expr, string $kind, string $containerMethod): ?array
    {
        $chain = $this->extractChain($expr);

        if ($chain === []) {
            return null;
        }

        $factory = $chain[0];
        $name = $this->componentName($factory, $kind);
        $nested = [];

        foreach ($chain as $call) {
            $method = $call['method'] ?? null;
            $firstArgNode = $call['args'][0]['node'] ?? null;

            if (
                is_string($method)
                && $firstArgNode instanceof Expr\Array_
                && in_array($method, ['schema', 'entries'], true)
            ) {
                $nested[$method] = [];
                foreach ($firstArgNode->items as $item) {
                    $childKind = $kind === 'entry' ? 'entry' : 'field';
                    $child = $this->extractComponent($item->value, $childKind, $method);

                    if ($child !== null) {
                        $nested[$method][] = $child;
                    }
                }
            }
        }

        return [
            'kind' => $kind,
            'class' => $factory['class'] ?? null,
            'resolvedClass' => $factory['resolvedClass'] ?? null,
            'name' => $name,
            'line' => (int) ($factory['line'] ?? 0),
            'chain' => $chain,
            'containerMethod' => $containerMethod,
            'nested' => $nested,
        ];
    }

    private function componentName(array $factory, string $kind): string
    {
        $firstArg = $factory['args'][0]['value'] ?? null;

        if (is_array($firstArg) && ($firstArg['type'] ?? null) === 'string') {
            return (string) $firstArg['value'];
        }

        $class = (string) ($factory['class'] ?? 'Component');

        if ($kind === 'action') {
            return strtolower((string) preg_replace('/Action$/', '', $class));
        }

        return strtolower($class);
    }

    private function resolvedClassName(Name|Expr $class): string
    {
        if ($class instanceof Name) {
            $resolved = $class->getAttribute('resolvedName');

            if ($resolved instanceof Name) {
                return $resolved->toString();
            }

            return $class->toString();
        }

        return $this->printer->prettyPrintExpr($class);
    }

    private function shortClassName(Name|Expr $class): string
    {
        $resolved = $this->resolvedClassName($class);
        $parts = explode('\\', ltrim($resolved, '\\'));

        return (string) end($parts);
    }

    private function extractSnippet(Node $node): string
    {
        $start = $node->getStartFilePos();
        $end = $node->getEndFilePos();

        if ($start >= 0 && $end >= $start) {
            $snippet = substr($this->source, $start, ($end - $start) + 1);
        } else {
            $lines = explode("\n", $this->source);
            $startLine = max(0, $node->getStartLine() - 1);
            $endLine = max($startLine, $node->getEndLine() - 1);
            $snippet = implode(' ', array_slice($lines, $startLine, ($endLine - $startLine) + 1));
        }

        $snippet = preg_replace('/\s+/', ' ', trim($snippet)) ?? '';

        return mb_substr($snippet, 0, 160);
    }
}
