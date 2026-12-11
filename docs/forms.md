# Forms

## Field Types

| Field | Type Key | Description |
|-------|----------|-------------|
| `TextInput` | `text` | Single-line text |
| `TextareaInput` | `textarea` | Multi-line text |
| `NumberInput` | `number` | Numeric input |
| `PasswordInput` | `password` | Password input |
| `TextInput::email()` | `email` | Email input |
| `SelectInput` | `select` | Dropdown select |
| `Checkbox` | `checkbox` | Boolean checkbox |
| `Toggle` | `toggle` | Boolean toggle |
| `Radio` | `radio` | Radio button group |
| `Slider` | `slider` | Range slider |
| `DateTimePicker` | `datetime` | Date/time picker |
| `DateRangePicker` | `daterange` | Date range picker |
| `TimeInput` | `time` | Time picker |
| `ColorPicker` | `color` | Color picker |
| `IconPicker` | `icon_picker` | Icon selector |
| `CountrySelect` | `country_select` | Country dropdown |
| `CurrencyInput` | `currency` | Currency input |
| `CodeEditor` | `code_editor` | Code editor (monaco) |
| `MarkdownEditor` | `markdown` | Markdown editor |
| `RichEditor` | `rich_editor` | Rich text editor |
| `FileUpload` | `file_upload` | Single file upload |
| `MultiFileUpload` | `multi_file` | Multi file upload |
| `MediaPicker` | `media` | Media library picker |
| `SlugInput` | `slug` | URL slug input |
| `TagsInput` | `tags` | Tag input |
| `KeyValueField` | `key_value` | Key-value pair editor |
| `Builder` | `builder` | Dynamic form builder (supports presets) |
| `BuilderBlock` | `builder_block` | Builder block |
| `Placeholder` | `placeholder` | Static placeholder |
| `BelongsToSelect` | `belongs_to_select` | BelongsTo relation select |
| `BelongsToManySelect` | `belongs_to_many_select` | BelongsToMany relation select |
| `SpatieTagsInput` | `spatie_tags` | Spatie Tags integration (optional package) |

## Basic Usage

```php
$form->schema([
    TextInput::make('name')->required(),
    TextInput::make('email')->email()->required(),
    SelectInput::make('status')
        ->options(['active' => 'Active', 'inactive' => 'Inactive']),
]);
```

## Builder presets

```php
use Panelume\Forms\Fields\Builder;
use Panelume\Forms\Fields\BuilderBlock;

Builder::make('blocks')
    ->blocks([
        new BuilderBlock('hero', 'Hero', [
            TextInput::make('title'),
        ]),
    ])
    ->presets([
        ['label' => 'Welcome hero', 'type' => 'hero', 'defaults' => ['title' => 'Welcome']],
    ]);
```

UI shows a **Presets** row; insert seeds `defaults` into the new block.

## Wizard forms

Wizard schemas render with step progress (`Step i of n` + percent bar). Invalid Next surfaces a visible required-field message and dispatches `wizard:invalid`.

## Field Enhancements

```php
TextInput::make('name')
    ->required()
    ->hint('Full legal name')
    ->placeholder('e.g. John Doe')
    ->default('Anonymous');

TextInput::make('account_code')->disabled();
```

## Grid Layout

Set the number of columns on the form or on a section:

```php
use Panelume\Forms\Containers\Section;
use Panelume\Forms\Fields\TextInput;

$form->schema([
    Section::make('Contact details')
        ->columns(2)
        ->schema([
            TextInput::make('email')->email(),
            TextInput::make('phone'),
        ]),
]);
```

## Validation

For resource CRUD, Panelume derives rules from `required()`, `email()`, and numeric field bounds. During PATCH updates, the inferred `required` rule becomes `sometimes`. Return additional Laravel rule strings from the resource:

```php
// In a Resource subclass with imports for Form and Illuminate\Database\Eloquent\Model.
public function validationRules(?Model $record, ?Form $form): array
{
    return [
        'name' => 'string|min:2|max:100|regex:/^[\p{L} .-]+$/u',
    ];
}
```

## Error Handling

Server validation errors (422) map to individual fields automatically.

## Wizard

Multi-step forms using the Wizard container:

```php
use Panelume\Forms\Wizard\Step;
use Panelume\Forms\Wizard\Wizard;

Wizard::make('create-user')
    ->steps([
        Step::make('Basics')->components([
            TextInput::make('name')->required(),
            TextInput::make('email')->required()->email(),
        ]),
        Step::make('Details')->components([
            SelectInput::make('role')->options(['admin' => 'Admin', 'user' => 'User']),
            Toggle::make('is_active')->label('Active'),
        ]),
    ]);
```

## Translatable Field

Wrap any field for multi-locale input. Requires `panelume/translatable` package:

```php
use Panelume\Translatable\Translatable;

Translatable::wrap(
    MarkdownEditor::make('description')->label('Description'),
    ['en', 'tr'],
)
    ->rulesFor('en', ['required', 'max:1000'])
    ->rulesFor('tr', ['nullable', 'max:1000']);
```

## Spatie Tags Input

Requires `panelume/tags` package and `spatie/laravel-tags`:

```php
use Panelume\Tags\Fields\SpatieTagsInput;

SpatieTagsInput::make('tags')
    ->type('product')
    ->suggestions(['tech', 'office'])
    ->maxTags(5);
```

## Relationships

See [Relationships](relationships.md#form-fields) for Eloquent relation fields.

## Field Registration

Register custom field types:

```php
use Panelume\Forms\FieldRegistration;

$registration = app(FieldRegistration::class);
$registration->register($fieldRegistry);
```

Optional fields (like SpatieTagsInput) use `class_exists()` guards:

```php
if (class_exists(SpatieTagsInput::class)) {
    $registry->register('spatie_tags', SpatieTagsInput::class);
}
```

## Form Containers

Form containers allow you to structure complex forms into logical sections, tabs, and fieldsets.

### Section

Groups fields under a heading with optional description, icon, and collapsible behavior.

```php
use Panelume\Forms\Containers\Section;

Section::make('Personal Information')
    ->description('Basic user details')
    ->icon('user')
    ->columns(2)
    ->schema([
        TextInput::make('first_name')->required(),
        TextInput::make('last_name')->required(),
        TextInput::make('email')->required(),
        TextInput::make('phone'),
    ])
```

```php
// Collapsible section (collapsed by default)
Section::make('Advanced Settings')
    ->collapsible()
    ->collapsed()
    ->schema([
        // ...
    ])
```

### Tabs

Organize fields into tabbed panels. Each tab has its own label, optional icon, badge, and column layout.

```php
use Panelume\Forms\Containers\Tab;
use Panelume\Forms\Containers\Tabs;

Tabs::make()
    ->contained()   // bordered style (optional)
    ->activeTab(0)  // default active tab index
    ->tabs([
        Tab::make('Details')
            ->icon('info')
            ->badge('3')
            ->schema([
                TextInput::make('title')->required(),
                TextInput::make('slug'),
            ]),
        Tab::make('Settings')
            ->columns(2)
            ->schema([
                Toggle::make('is_active'),
                SelectInput::make('status')
                    ->options(['draft' => 'Draft', 'published' => 'Published']),
            ]),
        Tab::make('SEO')
            ->schema([
                TextareaInput::make('meta_description'),
                TagsInput::make('keywords'),
            ]),
    ])
```

### Fieldset

Groups fields in a bordered box with a legend label.

```php
use Panelume\Forms\Containers\Fieldset;

Fieldset::make('Address')
    ->description('Billing address information')
    ->columns(2)
    ->collapsible()
    ->schema([
        TextInput::make('street')->required(),
        TextInput::make('city')->required(),
        SelectInput::make('country')
            ->options(['us' => 'United States', 'tr' => 'Turkey']),
        TextInput::make('zip'),
    ])
```

### Nesting Containers

Containers can be nested inside each other:

```php
Section::make('Content')->schema([
    Tabs::make()->contained()->tabs([
        Tab::make('Main')->schema([
            TextInput::make('title'),
            RichEditor::make('body'),
        ]),
        Tab::make('Meta')->schema([
            Fieldset::make('SEO')->schema([
                TextInput::make('meta_title'),
                TextareaInput::make('meta_description'),
            ]),
        ]),
    ]),
])
```

### Using Containers in Forms

Containers are used alongside regular fields in the `Form::schema()` array:

```php
public function form(Form $form): Form
{
    return $form
        ->columns(2)
        ->schema([
            Section::make('Basic Info')->columns(2)->schema([
                TextInput::make('name')->required(),
                TextInput::make('email')->required(),
            ]),
            Fieldset::make('Pricing')->columns(2)->schema([
                CurrencyInput::make('price'),
                NumberInput::make('stock'),
            ]),
            Tabs::make()->tabs([
                Tab::make('Content')->schema([
                    RichEditor::make('description'),
                ]),
                Tab::make('Media')->schema([
                    MediaPicker::make('images'),
                ]),
            ]),
        ]);
}
```

## Dirty State Tracking

Forms track dirty state via:

```js
form.dirty     // boolean
form.addEventListener('dirty', handler);
```

## Reactive fields

Use `FormCondition::where()` for a single comparison and nest
`FormCondition::all()` and `FormCondition::any()` for AND and OR groups.
The original `visibleIf($field, $operator, $value)` signature also works.

```php
use Panelume\Forms\Fields\SelectInput;
use Panelume\Forms\Fields\TextInput;
use Panelume\Forms\FormCondition;

$company = FormCondition::where('type', '=', 'company');
$imported = FormCondition::where('source', '=', 'import');

TextInput::make('tax_number')
    ->visibleIf(FormCondition::any($company, $imported))
    ->disabledIf($imported)
    ->requiredIf(FormCondition::all($company, FormCondition::where('status', '=', 'active')));

SelectInput::make('city')->dependsOn(['country'], static function (array $values): array {
    return match ($values['country']) {
        'tr' => ['ankara' => 'Ankara', 'izmir' => 'İzmir'],
        'gb' => ['london' => 'London'],
        default => [],
    };
});
```

Conditions follow the current form values. They control rendering and input
state. Keep Laravel validation and authorization on mutations for any rule
that protects application data.

The built-in resource create/edit dialogs and standalone resource form
resolve opt-in select options through the panel-scoped
`POST /api/{resource}/form-options` and
`POST /api/{resource}/{id}/form/options` routes. The callback receives
only declared scalar or null values and an optional second argument
containing the authorized, tenant-scoped record during editing. Return
a map of option values to labels. Keep the callback read-only and scope its
queries to data the current actor may read. Panelume checks the resource's
create or record update ability before invoking it.

Register each dependent select under a unique field name in the resource
form. The callback stays on the server. The schema only declares
`dependsOn`. For embedded relation and nested-resource editors, the
shared field conditions work and selects use their schema-provided options.
