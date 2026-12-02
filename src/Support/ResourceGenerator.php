<?php

declare(strict_types=1);

namespace Panelume\Support;

use Illuminate\Support\Str;
use Symfony\Component\Yaml\Yaml;

class ResourceGenerator
{
    private const COLUMN_CLASSES = [
        'Panelume\\Tables\\Columns\\TextColumn',
        'Panelume\\Tables\\Columns\\DateColumn',
        'Panelume\\Tables\\Columns\\BooleanColumn',
    ];

    private const FIELD_CLASSES = [
        'Panelume\\Forms\\Fields\\TextInput',
        'Panelume\\Forms\\Fields\\PasswordInput',
        'Panelume\\Forms\\Fields\\Toggle',
        'Panelume\\Forms\\Fields\\TextareaInput',
        'Panelume\\Forms\\Fields\\DateTimePicker',
        'Panelume\\Forms\\Fields\\KeyValueField',
    ];

    /**
     * @param  array<string, string>  $analysis
     */
    public function generate(string $modelClass, array $analysis): string
    {
        $shortName = class_basename($modelClass);
        $slug = Str::of($shortName)->plural()->lower()->toString();
        $columns = $analysis['columns'] ?? [];
        $used = [];

        $tableColumns = $this->generateTableColumns($columns, $used);
        $formFields = $this->generateFormFields($columns, $used);

        $imports = array_values(array_unique([
            'Panelume\\Forms\\Form',
            'Illuminate\\Database\\Eloquent\\Model',
            ...self::COLUMN_CLASSES,
            ...self::FIELD_CLASSES,
            ...$used,
        ]));
        sort($imports);
        $importLines = implode("\n", array_map(fn (string $class) => "use {$class};", $imports));

        return <<<PHP
        <?php

        namespace App\Panelume\Resources;

        use App\Models\\{$shortName};
        use Panelume\Resources\Resource;
        use Panelume\Tables\Table;
        {$importLines}

        final class {$shortName}Resource extends Resource
        {
            protected string \$model = {$shortName}::class;

            protected string \$slug = '{$slug}';

            public function table(Table \$table): Table
            {
                return \$table->columns([
        {$tableColumns}
                ]);
            }

            public function form(Form \$form): Form
            {
        {$formFields}
            }

            public function validationRules(?Model \$record, ?Form \$form): array
            {
                // Email columns get a unique constraint at the database level;
                // surface it as a field validation error instead of a 500.
                \$table = (new (\$this->model()))->getTable();
                \$rules = [];

                foreach ((\$form?->toSchema()['fields'] ?? []) as \$field) {
                    if ((\$field['email'] ?? false) === true && isset(\$field['name'])) {
                        \$column = \$field['name'];

                        \$rules[\$column] = \$record !== null
                            ? "unique:{\$table},{\$column},{\$record->getKey()}"
                            : "unique:{\$table},{\$column}";
                    }
                }

                return \$rules;
            }
        }

        PHP;
    }

    /**
     * @param  array<string, string>  $columns
     * @param  list<string>  $used
     */
    private function generateTableColumns(array $columns, array &$used): string
    {
        if ($columns === []) {
            return '                    // No columns detected.';
        }

        $lines = [];

        foreach ($columns as $column => $type) {
            if (in_array($column, ['id', 'password', 'remember_token', 'updated_at'], true)) {
                continue;
            }

            $type = $this->normalizeType($type, $column);

            if ($column === 'created_at' || $type === 'datetime') {
                $used[] = 'Panelume\\Tables\\Columns\\DateColumn';
                $lines[] = "                    DateColumn::make('{$column}')->sortable()";

                continue;
            }

            if ($type === 'boolean') {
                $used[] = 'Panelume\\Tables\\Columns\\BooleanColumn';
                $lines[] = "                    BooleanColumn::make('{$column}')";

                continue;
            }

            $used[] = 'Panelume\\Tables\\Columns\\TextColumn';

            if (in_array($type, ['string', 'text'], true)) {
                $lines[] = "                    TextColumn::make('{$column}')->sortable()->searchable()";
            } elseif (in_array($type, ['integer', 'decimal'], true)) {
                $lines[] = "                    TextColumn::make('{$column}')->sortable()";
            } else {
                $lines[] = "                    TextColumn::make('{$column}')";
            }
        }

        return implode(",\n", $lines).',';
    }

    /**
     * Column types arrive driver-dependent (SQLite reports varchar/tinyint
     * where MySQL reports string/boolean), so normalize before mapping.
     */
    private function normalizeType(?string $type, string $column): string
    {
        $type = strtolower((string) $type);

        if (str_starts_with($column, 'is_') || str_starts_with($column, 'has_')) {
            return 'boolean';
        }

        return match (true) {
            in_array($type, ['bool', 'boolean'], true) => 'boolean',
            in_array($type, ['date', 'datetime', 'timestamp'], true) => 'datetime',
            str_contains($type, 'time') || str_contains($type, 'date') => 'datetime',
            in_array($type, ['text', 'mediumtext', 'longtext', 'clob'], true) => 'text',
            in_array($type, ['varchar', 'char'], true) => 'string',
            in_array($type, ['json', 'jsonb'], true) => 'json',
            str_contains($type, 'decimal') || str_contains($type, 'float')
                || str_contains($type, 'double') || str_contains($type, 'real') => 'decimal',
            str_contains($type, 'int') => 'integer',
            default => $type,
        };
    }

    /**
     * @param  array<string, string>  $columns
     * @param  list<string>  $used
     */
    private function generateFormFields(array $columns, array &$used): string
    {
        $fields = [];

        foreach ($columns as $column => $type) {
            if (in_array($column, ['id', 'created_at', 'updated_at', 'deleted_at', 'remember_token'], true)) {
                continue;
            }

            $type = $this->normalizeType($type, $column);

            if ($column === 'password') {
                $used[] = 'Panelume\\Forms\\Fields\\PasswordInput';
                $fields[] = "                PasswordInput::make('{$column}')->required()";

                continue;
            }

            if ($column === 'email') {
                $used[] = 'Panelume\\Forms\\Fields\\TextInput';
                $fields[] = "                TextInput::make('{$column}')->email()->required()";

                continue;
            }

            if ($type === 'boolean') {
                $used[] = 'Panelume\\Forms\\Fields\\Toggle';
                $fields[] = "                Toggle::make('{$column}')";

                continue;
            }

            if ($type === 'text') {
                $used[] = 'Panelume\\Forms\\Fields\\TextareaInput';
                $fields[] = "                TextareaInput::make('{$column}')";

                continue;
            }

            if ($type === 'datetime') {
                $used[] = 'Panelume\\Forms\\Fields\\DateTimePicker';
                $fields[] = "                DateTimePicker::make('{$column}')";

                continue;
            }

            if ($type === 'json') {
                $used[] = 'Panelume\\Forms\\Fields\\KeyValueField';
                $fields[] = "                KeyValueField::make('{$column}')";

                continue;
            }

            $used[] = 'Panelume\\Forms\\Fields\\TextInput';
            $fields[] = "                TextInput::make('{$column}')";
        }

        if ($fields === []) {
            return '                return $form->schema([]);'.PHP_EOL;
        }

        $schema = implode(",\n", $fields).',';

        return <<<PHP
                    return \$form->schema([
        {$schema}
                    ]);
        PHP.PHP_EOL;
    }

    /**
     * Declarative (no-PHP) resource definition, consumed by the YAML
     * resource loader. Same column/field mapping as the PHP generator.
     *
     * @param  array<string, mixed>  $analysis
     */
    public function generateYaml(string $modelClass, array $analysis): string
    {
        $shortName = class_basename($modelClass);
        $slug = Str::of($shortName)->plural()->lower()->toString();
        $columns = is_array($analysis['columns'] ?? null) ? $analysis['columns'] : [];
        $table = Str::snake(Str::plural($shortName));

        $tableColumns = [];
        $formFields = [];
        $validation = [];

        foreach ($columns as $column => $type) {
            $type = $this->normalizeType($type, $column);

            $isTableColumn = ! in_array($column, ['id', 'password', 'remember_token', 'updated_at'], true);
            $isFormField = ! in_array($column, ['id', 'created_at', 'updated_at', 'deleted_at', 'remember_token'], true);

            if ($isTableColumn) {
                $tableColumns[] = $this->yamlColumn($column, $type);
            }

            if ($isFormField) {
                [$field, $rule] = $this->yamlField($column, $type, $table);
                $formFields[] = $field;

                if ($rule !== null) {
                    $validation[$column] = $rule;
                }
            }
        }

        $definition = [
            'model' => $modelClass,
            'slug' => $slug,
        ];

        if ($tableColumns !== []) {
            $definition['columns'] = $tableColumns;
        }

        if ($formFields !== []) {
            $definition['fields'] = $formFields;
        }

        if ($validation !== []) {
            $definition['validation'] = $validation;
        }

        $yaml = Yaml::dump($definition, 6, 2);

        return "# Declarative Panelume resource for {$modelClass}.\n".
            '# Generated by: php artisan panelume:from-model '.class_basename($modelClass)." --format=yaml\n".
            "# Full schema vocabulary: see ArrayResource in panelume/panelume.\n\n".
            $yaml;
    }

    /**
     * @return array<string, mixed>
     */
    private function yamlColumn(string $column, string $type): array
    {
        if ($column === 'created_at' || $type === 'datetime') {
            return ['type' => 'date', 'name' => $column, 'sortable' => true];
        }

        if ($type === 'boolean') {
            return ['type' => 'boolean', 'name' => $column];
        }

        if (in_array($type, ['string', 'text'], true)) {
            return ['type' => 'text', 'name' => $column, 'sortable' => true, 'searchable' => true];
        }

        if (in_array($type, ['integer', 'decimal'], true)) {
            return ['type' => 'text', 'name' => $column, 'sortable' => true];
        }

        return ['type' => 'text', 'name' => $column];
    }

    /**
     * @return array{0: array<string, mixed>, 1: ?string}
     */
    private function yamlField(string $column, string $type, string $table): array
    {
        if ($column === 'password') {
            return [['type' => 'password', 'name' => $column, 'required' => true], null];
        }

        if ($column === 'email') {
            return [
                ['type' => 'email', 'name' => $column, 'required' => true],
                "unique:{$table},{$column}|email",
            ];
        }

        if ($type === 'boolean') {
            return [['type' => 'toggle', 'name' => $column], null];
        }

        if ($type === 'text' || $type === 'json') {
            return [['type' => 'textarea', 'name' => $column], null];
        }

        if ($type === 'datetime') {
            return [['type' => 'datetime', 'name' => $column], null];
        }

        return [['type' => 'text', 'name' => $column], null];
    }
}
