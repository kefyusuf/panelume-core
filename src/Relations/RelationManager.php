<?php

declare(strict_types=1);

namespace Panelume\Relations;

use Panelume\Forms\Form;
use Panelume\Tables\Table;

abstract class RelationManager
{
    public string $slug;

    public string $relationship;

    /** Whether the relation table renders a Create button. */
    public bool $creatable = false;

    /** Whether the relation table renders row Edit actions. */
    public bool $editable = false;

    /** Whether the relation table renders row Delete actions. */
    public bool $deletable = false;

    abstract public function table(): Table;

    abstract public function form(): Form;

    public function actions(): array
    {
        return [];
    }

    abstract public function label(): string;

    /**
     * Shape consumed by the fp-data-table relation-config attribute and the
     * detail-page view; mirrors Panelume\Support\Relation::toSchema().
     */
    public function toSchema(): array
    {
        $schema = [
            'name' => $this->relationship,
            'label' => $this->label(),
            'resourceSlug' => $this->slug,
            'foreignKey' => $this->relationship,
            'columns' => $this->table()->toSchema()['columns'] ?? [],
            'creatable' => $this->creatable,
            'editable' => $this->editable,
            'deletable' => $this->deletable,
            'attachable' => false,
            'detachable' => false,
            'description' => null,
        ];

        if ($this->creatable || $this->editable) {
            $schema['formSchema'] = $this->form()->toSchema()['fields'] ?? [];
        }

        return $schema;
    }
}
