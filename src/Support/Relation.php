<?php

declare(strict_types=1);

namespace Panelume\Support;

class Relation
{
    private string $name;

    private string $label;

    private string $resourceSlug;

    private string $foreignKey;

    private array $columns;

    // CRUD capabilities
    private ?array $formSchema = null;

    private bool $creatable = false;

    private bool $editable = false;

    private bool $deletable = false;

    private bool $attachable = false;

    private bool $detachable = false;

    private ?string $description = null;

    public function __construct(string $name, string $label, string $resourceSlug, string $foreignKey)
    {
        $this->name = $name;
        $this->label = $label;
        $this->resourceSlug = $resourceSlug;
        $this->foreignKey = $foreignKey;
        $this->columns = [];
    }

    public function columns(array $columns): self
    {
        $this->columns = $columns;

        return $this;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function label(): string
    {
        return $this->label;
    }

    public function resourceSlug(): string
    {
        return $this->resourceSlug;
    }

    public function foreignKey(): string
    {
        return $this->foreignKey;
    }

    public function getColumns(): array
    {
        return $this->columns;
    }

    public function isCreatable(): bool
    {
        return $this->creatable;
    }

    public function isEditable(): bool
    {
        return $this->editable;
    }

    public function isDeletable(): bool
    {
        return $this->deletable;
    }

    public function isAttachable(): bool
    {
        return $this->attachable;
    }

    public function isDetachable(): bool
    {
        return $this->detachable;
    }

    public function getFormSchema(): ?array
    {
        return $this->formSchema;
    }

    public function form(array $fields): self
    {
        $this->formSchema = $fields;

        return $this;
    }

    public function creatable(bool $creatable = true): self
    {
        $this->creatable = $creatable;

        return $this;
    }

    public function editable(bool $editable = true): self
    {
        $this->editable = $editable;

        return $this;
    }

    public function deletable(bool $deletable = true): self
    {
        $this->deletable = $deletable;

        return $this;
    }

    public function attachable(bool $attachable = true): self
    {
        $this->attachable = $attachable;

        return $this;
    }

    public function detachable(bool $detachable = true): self
    {
        $this->detachable = $detachable;

        return $this;
    }

    public function description(string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function toSchema(): array
    {
        $schema = [
            'name' => $this->name,
            'label' => $this->label,
            'resourceSlug' => $this->resourceSlug,
            'foreignKey' => $this->foreignKey,
            'columns' => array_map(fn ($c) => method_exists($c, 'toSchema') ? $c->toSchema() : $c, $this->columns),
            'creatable' => $this->creatable,
            'editable' => $this->editable,
            'deletable' => $this->deletable,
            'attachable' => $this->attachable,
            'detachable' => $this->detachable,
            'description' => $this->description,
        ];

        if (($this->creatable || $this->editable) && $this->formSchema) {
            $schema['formSchema'] = array_map(
                fn ($f) => method_exists($f, 'toSchema') ? $f->toSchema() : $f,
                $this->formSchema
            );
        }

        return $schema;
    }
}
