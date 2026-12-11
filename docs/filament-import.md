# Filament Resource Import

Panelume includes a CLI tool that converts a FilamentPHP `Resource` class into a Panelume `Resource` class. This lets you migrate from Filament to Panelume incrementally.

## Overview

The importer parses a Filament resource file using PHP-Parser, walks the AST, and emits a Panelume equivalent using a code generator. Coverage is high for common patterns (form schema, table columns, filters, basic actions) but not exhaustive — see the coverage report and limitations below.

The output is a normal PHP file you can review, edit, and commit. The importer does not run the new file automatically.

## Prerequisites

- PHP 8.3 or newer and an installed Panelume Core package.
- A Filament 3.x resource source file.

Core installs `nikic/php-parser` as a runtime dependency. The importer reads the source file through PHP-Parser's AST and can analyze it without loading the Filament class.

## CLI Usage

```bash
php artisan panelume:filament:import path/to/Resource.php --dry-run
```

| Argument | Required | Description                                                  |
|----------|----------|--------------------------------------------------------------|
| `path`   | Yes      | Path to the Filament resource file (relative to project root)  |

| Option          | Description                                                        |
|-----------------|--------------------------------------------------------------------|
| `--output=`     | Output file or directory. Defaults to `app/Panelume/Resources/`     |
| `--dry-run`     | Print the generated code to stdout, do not write to disk           |

### Examples

```bash
# Dry-run first to inspect output
php artisan panelume:filament:import app/Filament/Resources/UserResource.php --dry-run

# Write to default location
php artisan panelume:filament:import app/Filament/Resources/UserResource.php

# Custom output path
php artisan panelume:filament:import app/Filament/Resources/PostResource.php --output=app/Panelume/Resources/PostResource.php
```

## What Gets Imported

The importer walks the Filament resource and emits a Panelume equivalent for these elements:

| Filament element       | Panelume equivalent      | Notes                                      |
|------------------------|---------------------------|--------------------------------------------|
| `Resource` class meta  | Resource navigation       | Model, slug, navigation label/icon         |
| `form()` schema        | 32 field types             | See `ComponentEmitter::FIELD_MAP`          |
| `table()` columns      | 11 column types            | See `ComponentEmitter::COLUMN_MAP`         |
| `table()` filters      | 7 filter types             | See `ComponentEmitter::FILTER_MAP`         |
| `actions()` array      | `actions()` in `Resource`  | Basic action export                        |
| `relations()` manager  | Limited support            | Manual review recommended                  |

### Field type coverage (32 types)

TextInput, Textarea, Select, Repeater, Toggle, Checkbox, DateTimePicker, DatePicker, NumberInput, FileUpload, MarkdownEditor, RichEditor, ColorPicker, KeyValue, Builder, TagsInput, Hidden, PasswordInput, TimePicker, Color, CodeEditor, Slug, Placeholder, Radio, IconPicker, CountrySelect, CurrencyInput, Slider, BelongsToSelect, BelongsToManySelect.

### Column type coverage (11 types)

TextColumn, DateColumn, BooleanColumn, ImageColumn, BelongsToColumn, HasManyColumn, CountColumn, BadgeColumn, IconColumn, ToggleColumn, ColorColumn.

### Filter type coverage (7 types)

SelectFilter, TernaryFilter, BooleanFilter, Filter, DateFilter, DateRangeFilter, TrashedFilter.

For the exact FQCN mapping for each, see `ComponentEmitter::FIELD_MAP` / `COLUMN_MAP` / `FILTER_MAP` in `packages/panelume/src/Support/Filament/ComponentEmitter.php`.

## Output Example

A Filament `UserResource` with a form (3 fields) and a table (2 columns) imports to approximately:

```php
<?php

namespace App\Panelume\Resources;

use App\Models\User;
use Panelume\Resources\Resource;
use Panelume\Forms\Form;
use Panelume\Tables\Table;
use Panelume\Forms\Fields\TextInput;
use Panelume\Forms\Fields\Toggle;
use Panelume\Tables\Columns\TextColumn;
use Panelume\Tables\Columns\BooleanColumn;

class UserResource extends Resource
{
    protected string $model = User::class;
    protected string $slug = 'users';

    public function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('name')->required(),
            TextInput::make('email')->email()->required(),
            Toggle::make('is_active'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name'),
            BooleanColumn::make('is_active'),
        ]);
    }
}
```

This is a starting point — you should review and adjust naming, validation, and any custom logic before using it in production.

## Coverage Report

After generating code, the importer prints a coverage report. Any element that could not be fully translated is marked with a `// TODO[fastpanel-import]` comment in the generated file:

```php
// TODO[fastpanel-import]: original Filament source at app/Filament/Resources/OrderResource.php:42.
SelectInput::make('status')->options(['draft' => 'Draft', 'published' => 'Published']),
```

The comment points to the source file and line number, so you can manually review and translate. The CLI also prints a summary of TODOs at the end of the run.

## Limitations

The importer is **best-effort**, not exhaustive. Known limitations:

- **Filament 3.x only** — Filament 2.x and 4.x are not supported (parser targets 3.x AST shape).
- **Closure-based dynamic logic** — `->options(fn() => ...)`, `->visible(fn() => ...)`, `->disabled(fn() => ...)` are NOT preserved. The whole method call is dropped and replaced with a `// TODO[fastpanel-import]` comment; the original snippet is included in the CLI report for manual translation. Section/Tab container closures (Panelume native) are not auto-emitted — those don't exist in Filament source.
- **Custom field/column/filter types** — any class not in the `FIELD_MAP` / `COLUMN_MAP` / `FILTER_MAP` is left as a TODO. You can extend the maps to add support.
- **Relations manager** — limited support; many-to-many and pivot tables need manual handling.
- **Header actions and bulk actions** — partially supported; complex action logic may need manual translation.
- **Validation rules** — review the generated methods and move resource-specific rules into `Resource::validationRules()`. The emitter copies a fluent call only when the target class implements that method.

Always review the output file with a diff before committing.

## Examples

### Example 1: Import a standalone resource

```bash
php artisan panelume:filament:import app/Filament/Resources/ProductResource.php
```

Output: `app/Panelume/Resources/ProductResource.php` (created or overwritten if exists).

### Example 2: Dry-run before committing

```bash
php artisan panelume:filament:import app/Filament/Resources/ProductResource.php --dry-run > /tmp/product-resource.php
# Review the file
cat /tmp/product-resource.php
# If happy, run without --dry-run
php artisan panelume:filament:import app/Filament/Resources/ProductResource.php
```

### Example 3: Custom output path

```bash
php artisan panelume:filament:import app/Filament/Resources/UserResource.php --output=app/Panelume/Admin/UserResource.php
```

Useful when grouping Panelume resources by panel or feature area.
