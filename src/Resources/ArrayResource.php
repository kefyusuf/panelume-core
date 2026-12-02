<?php

declare(strict_types=1);

namespace Panelume\Resources;

use Illuminate\Database\Eloquent\Model;
use Panelume\Forms\Fields\Checkbox;
use Panelume\Forms\Fields\DateTimePicker;
use Panelume\Forms\Fields\Field;
use Panelume\Forms\Fields\NumberInput;
use Panelume\Forms\Fields\PasswordInput;
use Panelume\Forms\Fields\SelectInput;
use Panelume\Forms\Fields\TextareaInput;
use Panelume\Forms\Fields\TextInput;
use Panelume\Forms\Fields\Toggle;
use Panelume\Forms\Form;
use Panelume\Panel\PanelConfigurationException;
use Panelume\Tables\Columns\BadgeColumn;
use Panelume\Tables\Columns\BooleanColumn;
use Panelume\Tables\Columns\Column;
use Panelume\Tables\Columns\DateColumn;
use Panelume\Tables\Columns\TextColumn;
use Panelume\Tables\Table;

/**
 * Declarative resource compiled from an array definition — the target of the
 * YAML loader and the canonical "no PHP" resource path. Drop a *.yaml file
 * into app/Panelume/Resources (see YamlResourceLoader) or build definitions
 * at runtime and register them directly.
 *
 * Definition shape:
 * [
 *   'model' => User::class,          // required
 *   'slug'  => 'users',              // required
 *   'navigationLabel' => 'Users',
 *   'navigationGroup' => 'Team',
 *   'columns' => [                   // table columns
 *      ['type' => 'text', 'name' => 'name', 'label' => 'Name', 'sortable' => true, 'searchable' => true],
 *      ['type' => 'date', 'name' => 'created_at', 'sortable' => true],
 *      ['type' => 'badge', 'name' => 'status'],
 *      ['type' => 'boolean', 'name' => 'is_active'],
 *   ],
 *   'fields' => [                    // form fields
 *      ['type' => 'text', 'name' => 'name', 'label' => 'Name', 'required' => true],
 *      ['type' => 'email', 'name' => 'email'],
 *      ['type' => 'select', 'name' => 'role', 'options' => ['admin' => 'Admin']],
 *      ['type' => 'toggle', 'name' => 'is_active'],
 *      ['type' => 'date', 'name' => 'joined_at'],   // or 'datetime'
 *   ],
 *   'validation' => ['name' => 'required|string'],
 * ]
 *
 * Field options apply to every type: label, required, disabled, readonly,
 * hint, placeholder, default. select additionally accepts 'options'.
 */
final class ArrayResource extends Resource
{
    /** @var array<string, mixed> */
    private array $definition;

    private Table $table;

    private ?Form $form;

    /**
     * @param  array<string, mixed>  $definition
     */
    public static function fromDefinition(array $definition): self
    {
        $resource = new self;
        $resource->definition = $definition;
        $resource->bootDefinition();

        return $resource;
    }

    private function bootDefinition(): void
    {
        foreach (['model', 'slug'] as $required) {
            if (! is_string($this->definition[$required] ?? null) || $this->definition[$required] === '') {
                throw new PanelConfigurationException(
                    "Declarative resource requires a non-empty [{$required}] definition key."
                );
            }
        }

        $this->model = $this->definition['model'];
        $this->slug = $this->definition['slug'];
        $this->navigationLabel = is_string($this->definition['navigationLabel'] ?? null)
            ? $this->definition['navigationLabel']
            : '';

        $this->navigationGroup = is_string($this->definition['navigationGroup'] ?? null)
            ? $this->definition['navigationGroup']
            : null;

        $this->table = $this->buildTable();
        $this->form = $this->buildForm();
    }

    public function model(): string
    {
        return $this->model;
    }

    public function slug(): string
    {
        return $this->slug;
    }

    public function getTable(): Table
    {
        return $this->table;
    }

    public function getForm(): ?Form
    {
        return $this->form;
    }

    /**
     * @return array<string, string>
     */
    public function validationRules(?Model $record, ?Form $form): array
    {
        $rules = $this->definition['validation'] ?? [];

        if (! is_array($rules)) {
            throw new PanelConfigurationException(
                "Declarative resource [{$this->slug}] validation must be an array of field rules."
            );
        }

        return $rules;
    }

    private function buildTable(): Table
    {
        $columns = $this->definition['columns'] ?? [];
        if (! is_array($columns)) {
            throw new PanelConfigurationException(
                "Declarative resource [{$this->slug}] columns must be a list of column definitions."
            );
        }

        $built = [];

        foreach ($columns as $index => $column) {
            if (! is_array($column) || ! is_string($column['name'] ?? null) || $column['name'] === '') {
                throw new PanelConfigurationException(
                    "Declarative resource [{$this->slug}] column #{$index} requires a [name]."
                );
            }

            $built[] = $this->buildColumn($index, $column);
        }

        return (new Table)->columns($built);
    }

    /**
     * @param  array<string, mixed>  $column
     */
    private function buildColumn(int $index, array $column): Column
    {
        $name = $column['name'];
        $type = is_string($column['type'] ?? null) ? $column['type'] : 'text';

        $built = match ($type) {
            'text' => TextColumn::make($name),
            'date' => DateColumn::make($name),
            'badge' => BadgeColumn::make($name),
            'boolean' => BooleanColumn::make($name),
            default => throw new PanelConfigurationException(
                "Declarative resource [{$this->slug}] column [{$name}] has unknown type [{$type}] (known: text, date, badge, boolean)."
            ),
        };

        if (is_string($column['label'] ?? null)) {
            $built->label($column['label']);
        }

        if ($column['sortable'] ?? false) {
            $built->sortable();
        }

        if ($column['searchable'] ?? false) {
            if (! $built instanceof TextColumn) {
                throw new PanelConfigurationException(
                    "Declarative resource [{$this->slug}] column [{$name}] is searchable but only text columns support search."
                );
            }

            $built->searchable();
        }

        return $built;
    }

    private function buildForm(): ?Form
    {
        $fields = $this->definition['fields'] ?? [];
        if (! is_array($fields)) {
            throw new PanelConfigurationException(
                "Declarative resource [{$this->slug}] fields must be a list of field definitions."
            );
        }

        if ($fields === []) {
            return null;
        }

        $built = [];

        foreach ($fields as $index => $field) {
            if (! is_array($field) || ! is_string($field['name'] ?? null) || $field['name'] === '') {
                throw new PanelConfigurationException(
                    "Declarative resource [{$this->slug}] field #{$index} requires a [name]."
                );
            }

            $built[] = $this->buildField($index, $field);
        }

        return (new Form)->schema($built);
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function buildField(int $index, array $field): Field
    {
        $name = $field['name'];
        $type = is_string($field['type'] ?? null) ? $field['type'] : 'text';

        $built = match ($type) {
            'text' => TextInput::make($name),
            'email' => TextInput::make($name)->email(),
            'password' => PasswordInput::make($name),
            'number' => NumberInput::make($name),
            'textarea' => TextareaInput::make($name),
            'select' => SelectInput::make($name)->options(
                is_array($field['options'] ?? null) ? $field['options'] : []
            ),
            'checkbox' => Checkbox::make($name),
            'toggle' => Toggle::make($name),
            'date', 'datetime' => DateTimePicker::make($name),
            default => throw new PanelConfigurationException(
                "Declarative resource [{$this->slug}] field [{$name}] has unknown type [{$type}] (known: text, email, password, number, textarea, select, checkbox, toggle, date, datetime)."
            ),
        };

        if (is_string($field['label'] ?? null)) {
            $built->label($field['label']);
        }

        if ($field['required'] ?? false) {
            $built->required();
        }

        if ($field['disabled'] ?? false) {
            $built->disabled();
        }

        if ($field['readonly'] ?? false) {
            $built->readonly();
        }

        if (is_string($field['hint'] ?? null)) {
            $built->hint($field['hint']);
        }

        if (is_string($field['placeholder'] ?? null)) {
            $built->placeholder($field['placeholder']);
        }

        if (array_key_exists('default', $field)) {
            $built->default($field['default']);
        }

        return $built;
    }
}
