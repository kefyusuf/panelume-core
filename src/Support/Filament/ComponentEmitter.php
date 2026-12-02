<?php

declare(strict_types=1);

namespace Panelume\Support\Filament;

use Illuminate\Support\Str;

final class ComponentEmitter
{
    /**
     * @var array<string, array{fqcn: string, short: string}>
     */
    private const FIELD_MAP = [
        'TextInput' => ['fqcn' => 'Panelume\\Forms\\Fields\\TextInput', 'short' => 'TextInput'],
        'Textarea' => ['fqcn' => 'Panelume\\Forms\\Fields\\TextareaInput', 'short' => 'TextareaInput'],
        'TextareaInput' => ['fqcn' => 'Panelume\\Forms\\Fields\\TextareaInput', 'short' => 'TextareaInput'],
        'Select' => ['fqcn' => 'Panelume\\Forms\\Fields\\SelectInput', 'short' => 'SelectInput'],
        'SelectInput' => ['fqcn' => 'Panelume\\Forms\\Fields\\SelectInput', 'short' => 'SelectInput'],
        'Repeater' => ['fqcn' => 'Panelume\\Forms\\Fields\\Repeater', 'short' => 'Repeater'],
        'Toggle' => ['fqcn' => 'Panelume\\Forms\\Fields\\Toggle', 'short' => 'Toggle'],
        'Checkbox' => ['fqcn' => 'Panelume\\Forms\\Fields\\Checkbox', 'short' => 'Checkbox'],
        'DateTimePicker' => ['fqcn' => 'Panelume\\Forms\\Fields\\DateTimePicker', 'short' => 'DateTimePicker'],
        'DatePicker' => ['fqcn' => 'Panelume\\Forms\\Fields\\DateTimePicker', 'short' => 'DateTimePicker'],
        'NumberInput' => ['fqcn' => 'Panelume\\Forms\\Fields\\NumberInput', 'short' => 'NumberInput'],
        'FileUpload' => ['fqcn' => 'Panelume\\Forms\\Fields\\FileUpload', 'short' => 'FileUpload'],
        'MarkdownEditor' => ['fqcn' => 'Panelume\\Forms\\Fields\\MarkdownEditor', 'short' => 'MarkdownEditor'],
        'RichEditor' => ['fqcn' => 'Panelume\\Forms\\Fields\\RichEditor', 'short' => 'RichEditor'],
        'ColorPicker' => ['fqcn' => 'Panelume\\Forms\\Fields\\ColorPicker', 'short' => 'ColorPicker'],
        'KeyValue' => ['fqcn' => 'Panelume\\Forms\\Fields\\KeyValueField', 'short' => 'KeyValueField'],
        'Builder' => ['fqcn' => 'Panelume\\Forms\\Fields\\Builder', 'short' => 'Builder'],
        'TagsInput' => ['fqcn' => 'Panelume\\Forms\\Fields\\TagsInput', 'short' => 'TagsInput'],
        'Hidden' => ['fqcn' => 'Panelume\\Forms\\Fields\\HiddenInput', 'short' => 'HiddenInput'],
        'PasswordInput' => ['fqcn' => 'Panelume\\Forms\\Fields\\PasswordInput', 'short' => 'PasswordInput'],
        'TimePicker' => ['fqcn' => 'Panelume\\Forms\\Fields\\TimeInput', 'short' => 'TimeInput'],
        'Color' => ['fqcn' => 'Panelume\\Forms\\Fields\\ColorPicker', 'short' => 'ColorPicker'],
        'CodeEditor' => ['fqcn' => 'Panelume\\Forms\\Fields\\CodeEditor', 'short' => 'CodeEditor'],
        'Slug' => ['fqcn' => 'Panelume\\Forms\\Fields\\SlugInput', 'short' => 'SlugInput'],
        'Placeholder' => ['fqcn' => 'Panelume\\Forms\\Fields\\Placeholder', 'short' => 'Placeholder'],
        'Radio' => ['fqcn' => 'Panelume\\Forms\\Fields\\Radio', 'short' => 'Radio'],
        'IconPicker' => ['fqcn' => 'Panelume\\Forms\\Fields\\IconPicker', 'short' => 'IconPicker'],
        'CountrySelect' => ['fqcn' => 'Panelume\\Forms\\Fields\\CountrySelect', 'short' => 'CountrySelect'],
        'CurrencyInput' => ['fqcn' => 'Panelume\\Forms\\Fields\\CurrencyInput', 'short' => 'CurrencyInput'],
        'Slider' => ['fqcn' => 'Panelume\\Forms\\Fields\\Slider', 'short' => 'Slider'],
        'BelongsToSelect' => ['fqcn' => 'Panelume\\Forms\\Fields\\BelongsToSelect', 'short' => 'BelongsToSelect'],
        'BelongsToManySelect' => ['fqcn' => 'Panelume\\Forms\\Fields\\BelongsToManySelect', 'short' => 'BelongsToManySelect'],
    ];

    /**
     * @var array<string, array{fqcn: string, short: string}>
     */
    private const COLUMN_MAP = [
        'TextColumn' => ['fqcn' => 'Panelume\\Tables\\Columns\\TextColumn', 'short' => 'TextColumn'],
        'DateColumn' => ['fqcn' => 'Panelume\\Tables\\Columns\\DateColumn', 'short' => 'DateColumn'],
        'BooleanColumn' => ['fqcn' => 'Panelume\\Tables\\Columns\\BooleanColumn', 'short' => 'BooleanColumn'],
        'ImageColumn' => ['fqcn' => 'Panelume\\Tables\\Columns\\ImageColumn', 'short' => 'ImageColumn'],
        'BelongsToColumn' => ['fqcn' => 'Panelume\\Tables\\Columns\\BelongsToColumn', 'short' => 'BelongsToColumn'],
        'HasManyColumn' => ['fqcn' => 'Panelume\\Tables\\Columns\\HasManyColumn', 'short' => 'HasManyColumn'],
        'CountColumn' => ['fqcn' => 'Panelume\\Tables\\Columns\\CountColumn', 'short' => 'CountColumn'],
        'BadgeColumn' => ['fqcn' => 'Panelume\\Tables\\Columns\\BadgeColumn', 'short' => 'BadgeColumn'],
        'IconColumn' => ['fqcn' => 'Panelume\\Tables\\Columns\\IconColumn', 'short' => 'IconColumn'],
        'ToggleColumn' => ['fqcn' => 'Panelume\\Tables\\Columns\\ToggleColumn', 'short' => 'ToggleColumn'],
        'ColorColumn' => ['fqcn' => 'Panelume\\Tables\\Columns\\ColorColumn', 'short' => 'ColorColumn'],
    ];

    /**
     * @var array<string, array{fqcn: string, short: string}>
     */
    private const FILTER_MAP = [
        'SelectFilter' => ['fqcn' => 'Panelume\\Tables\\Filters\\SelectFilter', 'short' => 'SelectFilter'],
        'TernaryFilter' => ['fqcn' => 'Panelume\\Tables\\Filters\\BooleanFilter', 'short' => 'BooleanFilter'],
        'BooleanFilter' => ['fqcn' => 'Panelume\\Tables\\Filters\\BooleanFilter', 'short' => 'BooleanFilter'],
        'Filter' => ['fqcn' => 'Panelume\\Tables\\Filters\\SelectFilter', 'short' => 'SelectFilter'],
        'DateFilter' => ['fqcn' => 'Panelume\\Tables\\Filters\\DateRangeFilter', 'short' => 'DateRangeFilter'],
        'DateRangeFilter' => ['fqcn' => 'Panelume\\Tables\\Filters\\DateRangeFilter', 'short' => 'DateRangeFilter'],
        'TrashedFilter' => ['fqcn' => 'Panelume\\Tables\\Filters\\TrashedFilter', 'short' => 'TrashedFilter'],
    ];

    /**
     * @var array<string, array{fqcn: string, short: string}>
     */
    private const ENTRY_MAP = [
        'TextEntry' => ['fqcn' => 'Panelume\\Infolists\\Entries\\TextEntry', 'short' => 'TextEntry'],
        'BooleanEntry' => ['fqcn' => 'Panelume\\Infolists\\Entries\\BooleanEntry', 'short' => 'BooleanEntry'],
        'ColorEntry' => ['fqcn' => 'Panelume\\Infolists\\Entries\\ColorEntry', 'short' => 'ColorEntry'],
        'EmailEntry' => ['fqcn' => 'Panelume\\Infolists\\Entries\\EmailEntry', 'short' => 'EmailEntry'],
        'HtmlEntry' => ['fqcn' => 'Panelume\\Infolists\\Entries\\HtmlEntry', 'short' => 'HtmlEntry'],
        'IconEntry' => ['fqcn' => 'Panelume\\Infolists\\Entries\\IconEntry', 'short' => 'IconEntry'],
        'ImageEntry' => ['fqcn' => 'Panelume\\Infolists\\Entries\\ImageEntry', 'short' => 'ImageEntry'],
        'SeparatorEntry' => ['fqcn' => 'Panelume\\Infolists\\Entries\\SeparatorEntry', 'short' => 'SeparatorEntry'],
        'UrlEntry' => ['fqcn' => 'Panelume\\Infolists\\Entries\\UrlEntry', 'short' => 'UrlEntry'],
    ];

    /**
     * @param  array<int, array<string, mixed>>  $components
     * @param  array<string, mixed>  $resource
     * @return array{0: string, 1: list<string>}
     */
    public function emitComponents(array $components, string $kind, ImportReport $report, int $indentLevel, array $resource): array
    {
        if ($components === []) {
            return ['', []];
        }

        $imports = [];
        $chunks = [];

        foreach ($components as $component) {
            [$lines, $componentImports] = $this->emitComponent($component, $kind, $report, $indentLevel, $resource);
            $imports = [...$imports, ...$componentImports];
            $chunks[] = $this->joinLines($lines);
        }

        return [implode("\n", $chunks), array_values(array_unique($imports))];
    }

    /**
     * @param  array<int, array<string, mixed>>  $args
     */
    public function renderArgs(array $args): string
    {
        $rendered = [];

        foreach ($args as $arg) {
            $rendered[] = $this->renderValue($arg['value'] ?? null);
        }

        return implode(', ', array_filter($rendered, static fn (?string $value): bool => $value !== null));
    }

    /**
     * @param  array<string, mixed>  $call
     */
    public function callContainsClosure(array $call): bool
    {
        foreach ($call['args'] ?? [] as $arg) {
            if ($this->valueContainsClosure($arg['value'] ?? null)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $resource
     * @param  array<string, mixed>  $call
     */
    public function appendCallTodos(ImportReport $report, array $resource, array $call, string $reason, bool $countAsUnsupported = false): void
    {
        foreach ($call['args'] ?? [] as $arg) {
            foreach ($this->closureEntries($arg['value'] ?? null) as $closure) {
                $report->addTodo(
                    (string) ($resource['relativePath'] ?? 'resource.php'),
                    (int) $closure['line'],
                    (string) $closure['snippet'],
                    $reason,
                    $countAsUnsupported
                );
            }
        }
    }

    /**
     * @param  array<string, mixed>  $component
     * @param  array<string, mixed>  $resource
     * @return array{0: list<string>, 1: list<string>}
     */
    private function emitComponent(array $component, string $kind, ImportReport $report, int $indentLevel, array $resource): array
    {
        $target = $this->resolveTarget($component, $kind);
        $imports = [];
        $lines = [];
        $isSupported = true;

        if ($target === null) {
            $target = $this->fallbackTarget($kind);
            $isSupported = false;
            $report->addTodo(
                (string) ($resource['relativePath'] ?? 'resource.php'),
                (int) ($component['line'] ?? 0),
                (string) ($component['class'] ?? 'unknown component'),
                "Unsupported {$kind} component [".($component['class'] ?? 'unknown').']'
            );
        }

        $imports[] = $target['fqcn'];

        $comments = [];
        foreach ($component['chain'] ?? [] as $call) {
            if (!$this->callContainsClosure($call)) {
                continue;
            }

            $isSupported = false;
            $comments = [...$comments, ...$this->todoCommentLines($resource, $call)];
            $this->appendCallTodos($report, $resource, $call, "Unsupported closure for {$kind}->{$call['method']}()", false);
        }

        foreach ($comments as $comment) {
            $lines[] = $this->indent($indentLevel).$comment;
        }

        $factoryName = $this->componentFactoryName($component, $kind);
        $componentLines = [
            $this->indent($indentLevel).$target['short']."::make('{$factoryName}')",
        ];

        $chain = $component['chain'] ?? [];
        $rootCall = $chain[0] ?? null;

        foreach (array_slice($chain, $rootCall === null ? 0 : 1) as $call) {
            $method = $call['method'] ?? null;

            if (!is_string($method)) {
                continue;
            }

            if ($this->callContainsClosure($call)) {
                continue;
            }

            if ($kind === 'action' && ($component['containerMethod'] ?? null) === 'bulkActions' && $method === 'make') {
                continue;
            }

            if (isset($component['nested'][$method]) && method_exists($target['fqcn'], $method)) {
                [$nestedCode, $nestedImports] = $this->emitComponents($component['nested'][$method], $kind === 'entry' ? 'entry' : 'field', $report, $indentLevel + 2, $resource);
                $imports = [...$imports, ...$nestedImports];
                $componentLines[] = $this->indent($indentLevel + 1)."->{$method}([";
                if ($nestedCode !== '') {
                    $componentLines[] = $nestedCode;
                }
                $componentLines[] = $this->indent($indentLevel + 1).'])';

                continue;
            }

            if (!method_exists($target['fqcn'], $method)) {
                continue;
            }

            $componentLines[] = $this->indent($indentLevel + 1)."->{$method}(".$this->renderArgs($call['args'] ?? []).')';
        }

        if ($kind === 'action' && ($component['containerMethod'] ?? null) === 'bulkActions' && method_exists($target['fqcn'], 'bulk')) {
            $componentLines[] = $this->indent($indentLevel + 1).'->bulk()';
        }

        $componentLines[count($componentLines) - 1] .= ',';
        $lines = [...$lines, ...$componentLines];

        if ($isSupported) {
            $report->markSupported();
        } else {
            $report->markUnsupported();
        }

        return [$lines, array_values(array_unique($imports))];
    }

    /**
     * @param  array<string, mixed>  $component
     * @return array{fqcn: string, short: string}|null
     */
    private function resolveTarget(array $component, string $kind): ?array
    {
        $class = (string) ($component['class'] ?? '');

        return match ($kind) {
            'field' => self::FIELD_MAP[$class] ?? null,
            'column' => self::COLUMN_MAP[$class] ?? null,
            'filter' => self::FILTER_MAP[$class] ?? null,
            'entry' => self::ENTRY_MAP[$class] ?? null,
            'action' => ['fqcn' => 'Panelume\\Actions\\Action', 'short' => 'Action'],
            default => null,
        };
    }

    /**
     * @return array{fqcn: string, short: string}
     */
    private function fallbackTarget(string $kind): array
    {
        return match ($kind) {
            'field' => ['fqcn' => 'Panelume\\Forms\\Fields\\TextInput', 'short' => 'TextInput'],
            'column' => ['fqcn' => 'Panelume\\Tables\\Columns\\TextColumn', 'short' => 'TextColumn'],
            'filter' => ['fqcn' => 'Panelume\\Tables\\Filters\\SelectFilter', 'short' => 'SelectFilter'],
            'entry' => ['fqcn' => 'Panelume\\Infolists\\Entries\\TextEntry', 'short' => 'TextEntry'],
            default => ['fqcn' => 'Panelume\\Actions\\Action', 'short' => 'Action'],
        };
    }

    private function componentFactoryName(array $component, string $kind): string
    {
        $name = (string) ($component['name'] ?? 'item');

        if ($kind !== 'action') {
            return $name;
        }

        if ($name !== '') {
            return $name;
        }

        $class = (string) ($component['class'] ?? 'action');

        return Str::of($class)->replaceEnd('Action', '')->snake()->value();
    }

    private function renderValue(mixed $value): ?string
    {
        if (!is_array($value)) {
            return null;
        }

        return match ($value['type'] ?? null) {
            'string' => var_export((string) ($value['value'] ?? ''), true),
            'int', 'float' => (string) ($value['value'] ?? 0),
            'bool' => ($value['value'] ?? false) ? 'true' : 'false',
            'null' => 'null',
            'class_const', 'const', 'code' => (string) ($value['value'] ?? ''),
            'array' => $this->renderArray($value['items'] ?? []),
            default => null,
        };
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function renderArray(array $items): string
    {
        if ($items === []) {
            return '[]';
        }

        $segments = [];

        foreach ($items as $item) {
            $renderedValue = $this->renderValue($item['value'] ?? null);

            if ($renderedValue === null) {
                continue;
            }

            $renderedKey = $item['key'] ?? null;

            if (is_array($renderedKey)) {
                $key = $this->renderValue($renderedKey);
                $segments[] = $key !== null ? "{$key} => {$renderedValue}" : $renderedValue;
            } else {
                $segments[] = $renderedValue;
            }
        }

        return '['.implode(', ', $segments).']';
    }

    private function valueContainsClosure(mixed $value): bool
    {
        if (!is_array($value)) {
            return false;
        }

        if (($value['type'] ?? null) === 'closure') {
            return true;
        }

        if (($value['type'] ?? null) !== 'array') {
            return false;
        }

        foreach ($value['items'] ?? [] as $item) {
            if ($this->valueContainsClosure($item['key'] ?? null) || $this->valueContainsClosure($item['value'] ?? null)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $resource
     * @param  array<string, mixed>  $call
     * @return list<string>
     */
    private function todoCommentLines(array $resource, array $call): array
    {
        $lines = [];

        foreach ($call['args'] ?? [] as $arg) {
            foreach ($this->closureEntries($arg['value'] ?? null) as $closure) {
                $lines[] = '// TODO[fastpanel-import]: original Filament source at '.($resource['relativePath'] ?? 'resource.php').':'.$closure['line'];
                $lines[] = '// '.$closure['snippet'];
            }
        }

        return $lines;
    }

    /**
     * @return list<array{line: int, snippet: string}>
     */
    private function closureEntries(mixed $value): array
    {
        if (!is_array($value)) {
            return [];
        }

        if (($value['type'] ?? null) === 'closure') {
            return [[
                'line' => (int) ($value['line'] ?? 0),
                'snippet' => (string) ($value['snippet'] ?? ''),
            ]];
        }

        if (($value['type'] ?? null) !== 'array') {
            return [];
        }

        $closures = [];

        foreach ($value['items'] ?? [] as $item) {
            $closures = [...$closures, ...$this->closureEntries($item['key'] ?? null)];
            $closures = [...$closures, ...$this->closureEntries($item['value'] ?? null)];
        }

        return $closures;
    }

    /**
     * @param  list<string>  $lines
     */
    private function joinLines(array $lines): string
    {
        return implode("\n", array_filter($lines, static fn (string $line): bool => $line !== ''));
    }

    private function indent(int $level): string
    {
        return str_repeat('    ', $level);
    }
}
