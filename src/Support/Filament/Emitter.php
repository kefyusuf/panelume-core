<?php

declare(strict_types=1);

namespace Panelume\Support\Filament;

use Illuminate\Support\Str;
use Panelume\Forms\Form;
use Panelume\Infolists\Infolist;
use Panelume\Tables\Table;

final class Emitter
{
    public function __construct(private ?ComponentEmitter $componentEmitter = null)
    {
        $this->componentEmitter ??= new ComponentEmitter;
    }

    /**
     * @param  array<string, mixed>  $resource
     * @return array{code: string, report: ImportReport}
     */
    public function emit(array $resource): array
    {
        $report = new ImportReport;

        foreach (($resource['unsupportedFeatureCounts'] ?? []) as $feature => $count) {
            $report->addUnsupportedFeature((string) $feature, (int) $count);
        }

        $imports = [
            'Panelume\\Resources\\Resource',
        ];

        $className = (string) ($resource['className'] ?? 'ImportedResource');
        $model = $this->resolveModel($resource['model'] ?? null);

        if ($model !== null) {
            $imports[] = $model;
        }

        $methods = [];

        $table = $resource['sections']['table'] ?? [];
        if ($this->hasSectionContent($table, ['columns', 'filters', 'actions', 'headerActions', 'bulkActions'])) {
            [$code, $sectionImports] = $this->emitTableMethod($table, $resource, $report);
            $methods[] = $code;
            $imports = [...$imports, ...$sectionImports];
        }

        $form = $resource['sections']['form'] ?? [];
        if ($this->hasSectionContent($form, ['components'])) {
            [$code, $sectionImports] = $this->emitFormMethod($form, $resource, $report);
            $methods[] = $code;
            $imports = [...$imports, ...$sectionImports];
        }

        $infolist = $resource['sections']['infolist'] ?? [];
        if ($this->hasSectionContent($infolist, ['entries'])) {
            [$code, $sectionImports] = $this->emitInfolistMethod($infolist, $resource, $report);
            $methods[] = $code;
            $imports = [...$imports, ...$sectionImports];
        }

        if ($methods === []) {
            [$code, $sectionImports] = $this->emitFormMethod(['chain' => [], 'components' => []], $resource, $report);
            $methods[] = $code;
            $imports = [...$imports, ...$sectionImports];
        }

        $imports = array_values(array_unique(array_filter($imports)));
        sort($imports);

        $importLines = array_map(
            static fn (string $import): string => "use {$import};",
            $imports
        );

        $namespace = 'App\\Panelume\\Resources';
        $slug = $this->slugify($className);
        $modelExpression = $model !== null ? class_basename($model).'::class' : '\\Illuminate\\Database\\Eloquent\\Model::class';

        $body = implode("\n\n", $methods);

        $code = <<<PHP
<?php

namespace {$namespace};

{$this->joinLines($importLines)}

class {$className} extends Resource
{
    protected string \$model = {$modelExpression};

    protected string \$slug = '{$slug}';

{$body}
}
PHP;

        return [
            'code' => $code."\n",
            'report' => $report,
        ];
    }

    /**
     * @param  array<string, mixed>  $section
     * @param  array<string, mixed>  $resource
     * @return array{0: string, 1: list<string>}
     */
    private function emitTableMethod(array $section, array $resource, ImportReport $report): array
    {
        $imports = ['Panelume\\Tables\\Table'];

        [$columnsCode, $columnImports] = $this->componentEmitter->emitComponents($section['columns'] ?? [], 'column', $report, 4, $resource);
        [$filtersCode, $filterImports] = $this->componentEmitter->emitComponents($section['filters'] ?? [], 'filter', $report, 4, $resource);

        $actions = array_merge(
            $section['headerActions'] ?? [],
            $section['actions'] ?? [],
            $section['bulkActions'] ?? []
        );
        [$actionsCode, $actionImports] = $this->componentEmitter->emitComponents($actions, 'action', $report, 4, $resource);

        $imports = [...$imports, ...$columnImports, ...$filterImports, ...$actionImports];

        $chainLines = [
            '        return $table',
            '            ->columns([',
            $columnsCode,
            '            ])',
            '            ->filters([',
            $filtersCode,
            '            ])',
            '            ->actions([',
            $actionsCode,
            '            ])',
        ];

        foreach ($section['chain'] ?? [] as $call) {
            $method = $call['method'] ?? null;

            if (!is_string($method) || in_array($method, ['columns', 'filters', 'actions', 'headerActions', 'bulkActions', 'recordActions'], true)) {
                continue;
            }

            if (!method_exists(Table::class, $method)) {
                continue;
            }

            if ($this->componentEmitter->callContainsClosure($call)) {
                $this->componentEmitter->appendCallTodos($report, $resource, $call, "Unsupported closure for table->{$method}()");

                continue;
            }

            $chainLines[] = '            ->'.$method.'('.$this->componentEmitter->renderArgs($call['args'] ?? []).')';
        }

        $chainLines[count($chainLines) - 1] .= ';';

        $code = <<<PHP
    public function table(Table \$table): Table
    {
{$this->joinLines($chainLines)}
    }
PHP;

        return [$code, array_values(array_unique($imports))];
    }

    /**
     * @param  array<string, mixed>  $section
     * @param  array<string, mixed>  $resource
     * @return array{0: string, 1: list<string>}
     */
    private function emitFormMethod(array $section, array $resource, ImportReport $report): array
    {
        $imports = ['Panelume\\Forms\\Form'];
        [$componentsCode, $componentImports] = $this->componentEmitter->emitComponents($section['components'] ?? [], 'field', $report, 4, $resource);
        $imports = [...$imports, ...$componentImports];

        $chainLines = [
            '        return $form',
            '            ->schema([',
            $componentsCode,
            '            ])',
        ];

        foreach ($section['chain'] ?? [] as $call) {
            $method = $call['method'] ?? null;

            if (!is_string($method) || in_array($method, ['schema', 'fields', 'components'], true)) {
                continue;
            }

            if (!method_exists(Form::class, $method)) {
                continue;
            }

            if ($this->componentEmitter->callContainsClosure($call)) {
                $this->componentEmitter->appendCallTodos($report, $resource, $call, "Unsupported closure for form->{$method}()");

                continue;
            }

            $chainLines[] = '            ->'.$method.'('.$this->componentEmitter->renderArgs($call['args'] ?? []).')';
        }

        $chainLines[count($chainLines) - 1] .= ';';

        $code = <<<PHP
    public function form(Form \$form): Form
    {
{$this->joinLines($chainLines)}
    }
PHP;

        return [$code, array_values(array_unique($imports))];
    }

    /**
     * @param  array<string, mixed>  $section
     * @param  array<string, mixed>  $resource
     * @return array{0: string, 1: list<string>}
     */
    private function emitInfolistMethod(array $section, array $resource, ImportReport $report): array
    {
        $imports = ['Panelume\\Infolists\\Infolist'];
        [$entriesCode, $entryImports] = $this->componentEmitter->emitComponents($section['entries'] ?? [], 'entry', $report, 4, $resource);
        $imports = [...$imports, ...$entryImports];

        $chainLines = [
            '        return $infolist',
            '            ->schema([',
            $entriesCode,
            '            ])',
        ];

        foreach ($section['chain'] ?? [] as $call) {
            $method = $call['method'] ?? null;

            if (!is_string($method) || in_array($method, ['schema', 'entries', 'components'], true)) {
                continue;
            }

            if (!method_exists(Infolist::class, $method)) {
                continue;
            }

            if ($this->componentEmitter->callContainsClosure($call)) {
                $this->componentEmitter->appendCallTodos($report, $resource, $call, "Unsupported closure for infolist->{$method}()");

                continue;
            }

            $chainLines[] = '            ->'.$method.'('.$this->componentEmitter->renderArgs($call['args'] ?? []).')';
        }

        $chainLines[count($chainLines) - 1] .= ';';

        $code = <<<PHP
    public function infolist(Infolist \$infolist): Infolist
    {
{$this->joinLines($chainLines)}
    }
PHP;

        return [$code, array_values(array_unique($imports))];
    }

    private function resolveModel(mixed $model): ?string
    {
        if (!is_array($model)) {
            return null;
        }

        if (($model['type'] ?? null) === 'class_const') {
            return ltrim((string) ($model['class'] ?? ''), '\\');
        }

        if (($model['type'] ?? null) === 'code') {
            return ltrim((string) ($model['value'] ?? ''), '\\');
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $section
     * @param  list<string>  $keys
     */
    private function hasSectionContent(array $section, array $keys): bool
    {
        foreach ($keys as $key) {
            if (!empty($section[$key])) {
                return true;
            }
        }

        return !empty($section['chain']);
    }

    /**
     * @param  list<string>  $lines
     */
    private function joinLines(array $lines): string
    {
        return implode("\n", array_filter($lines, static fn (string $line): bool => $line !== ''));
    }

    private function slugify(string $name): string
    {
        $stem = preg_replace('/Resource$/', '', $name) ?? $name;
        $slug = Str::of($stem)->snake('-');

        return $slug->endsWith('s') ? $slug->value() : $slug->append('s')->value();
    }
}
