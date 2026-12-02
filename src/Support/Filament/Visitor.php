<?php

declare(strict_types=1);

namespace Panelume\Support\Filament;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\NodeVisitorAbstract;

final class Visitor extends NodeVisitorAbstract
{
    /**
     * @var array{
     *     className: ?string,
     *     model: array<string, mixed>|null,
     *     navigationIcon: array<string, mixed>|null,
     *     sections: array<string, array<string, mixed>>,
     *     unsupportedFeatures: list<string>,
     *     unsupportedFeatureCounts: array<string, int>,
     *     path: string,
     *     relativePath: string
     * }
     */
    private array $data;

    private ResourceSectionExtractor $sectionExtractor;

    public function __construct(
        private readonly string $source,
        private readonly string $path,
        private readonly string $relativePath
    ) {
        $this->sectionExtractor = new ResourceSectionExtractor($this->source);
        $this->data = [
            'className' => null,
            'model' => null,
            'navigationIcon' => null,
            'sections' => [
                'form' => ['chain' => [], 'components' => []],
                'table' => ['chain' => [], 'columns' => [], 'filters' => [], 'actions' => [], 'headerActions' => [], 'bulkActions' => []],
                'infolist' => ['chain' => [], 'entries' => []],
            ],
            'unsupportedFeatures' => [],
            'unsupportedFeatureCounts' => [],
            'path' => $this->path,
            'relativePath' => $this->relativePath,
        ];
    }

    public function enterNode(Node $node): ?int
    {
        if ($this->isLivewireDispatch($node)) {
            $this->recordUnsupportedFeature('livewire emit/dispatch');
        }

        return null;
    }

    public function leaveNode(Node $node): ?int
    {
        if ($node instanceof Stmt\Class_) {
            $this->processClass($node);
        }

        return null;
    }

    /**
     * @return array{
     *     className: ?string,
     *     model: array<string, mixed>|null,
     *     navigationIcon: array<string, mixed>|null,
     *     sections: array<string, array<string, mixed>>,
     *     unsupportedFeatures: list<string>,
     *     unsupportedFeatureCounts: array<string, int>,
     *     path: string,
     *     relativePath: string
     * }
     */
    public function data(): array
    {
        return $this->data;
    }

    private function processClass(Stmt\Class_ $class): void
    {
        if ($this->data['className'] === null && $class->name instanceof Identifier) {
            $this->data['className'] = $class->name->toString();
        }

        foreach ($class->stmts as $statement) {
            if ($statement instanceof Stmt\Property) {
                $this->processProperty($statement);
            }

            if (!$statement instanceof Stmt\ClassMethod) {
                continue;
            }

            $methodName = $statement->name->toString();

            if ($methodName === 'table') {
                $this->data['sections']['table'] = $this->sectionExtractor->extractTableSection($statement);
            } elseif ($methodName === 'form') {
                $this->data['sections']['form'] = $this->sectionExtractor->extractFormSection($statement);
            } elseif ($methodName === 'infolist') {
                $this->data['sections']['infolist'] = $this->sectionExtractor->extractInfolistSection($statement);
            } elseif ($methodName === 'getPages') {
                $this->recordUnsupportedFeature('getPages', $this->sectionExtractor->countReturnedArrayItems($statement));
            } elseif ($methodName === 'getRelations') {
                $this->recordUnsupportedFeature('relationManagers', $this->sectionExtractor->countReturnedArrayItems($statement));
            }
        }
    }

    private function processProperty(Stmt\Property $property): void
    {
        foreach ($property->props as $prop) {
            $name = $prop->name->toString();

            if ($name === 'model' && $prop->default instanceof Expr) {
                $this->data['model'] = $this->sectionExtractor->normalizeExpr($prop->default);
            }

            if ($name === 'navigationIcon' && $prop->default instanceof Expr) {
                $this->data['navigationIcon'] = $this->sectionExtractor->normalizeExpr($prop->default);
            }

            if ($name === 'relationManagers') {
                $count = $prop->default instanceof Expr\Array_ ? count($prop->default->items) : 1;
                $this->recordUnsupportedFeature('relationManagers', max(1, $count));
            }
        }
    }

    private function recordUnsupportedFeature(string $feature, int $count = 1): void
    {
        if (!in_array($feature, $this->data['unsupportedFeatures'], true)) {
            $this->data['unsupportedFeatures'][] = $feature;
        }

        $this->data['unsupportedFeatureCounts'][$feature] = ($this->data['unsupportedFeatureCounts'][$feature] ?? 0) + max(1, $count);
    }

    private function isLivewireDispatch(Node $node): bool
    {
        if ($node instanceof Expr\MethodCall && $node->name instanceof Identifier) {
            return in_array($node->name->toString(), ['dispatch', 'emit'], true);
        }

        if ($node instanceof Expr\FuncCall) {
            $name = $node->name;

            if ($name instanceof Name) {
                return in_array(strtolower($name->toString()), ['dispatch', 'emit'], true);
            }

            if ($name instanceof Expr\Variable && is_string($name->name)) {
                return in_array(strtolower($name->name), ['dispatch', 'emit'], true);
            }
        }

        return false;
    }
}
