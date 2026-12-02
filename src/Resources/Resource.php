<?php

declare(strict_types=1);

namespace Panelume\Resources;

use Illuminate\Database\Eloquent\Model;
use Panelume\Contracts\PanelumeResource;
use Panelume\Forms\Form;
use Panelume\Infolists\Entries\TextEntry;
use Panelume\Infolists\Infolist;
use Panelume\Relations\RelationManager;
use Panelume\Search\GlobalSearch;
use Panelume\Support\Relation;
use Panelume\Tables\Table;

abstract class Resource implements PanelumeResource
{
    protected string $model;

    protected string $slug;

    protected string $navigationLabel = '';

    protected ?string $navigationGroup = null;

    protected ?string $versionField = 'updated_at';

    public function model(): string
    {
        return $this->model;
    }

    public function slug(): string
    {
        return $this->slug;
    }

    public function navigationLabel(): string
    {
        return $this->navigationLabel ?: $this->slug;
    }

    public function navigationGroup(): ?string
    {
        return $this->navigationGroup;
    }

    public function getTable(): Table
    {
        return $this->table(new Table);
    }

    public function table(Table $table): Table
    {
        return $table;
    }

    public function getForm(): ?Form
    {
        return $this->form(new Form);
    }

    public function form(Form $form): ?Form
    {
        return null;
    }

    public function actions(): array
    {
        return [];
    }

    /**
     * Declared state transition map keyed by state field name.
     * Shape: {field: {initial, transitions: [{from,to,action}], lockAfter: {state: [fields]}}}
     *
     * @return array<string, mixed>
     */
    public function transitions(): array
    {
        return [];
    }

    /**
     * Relation write guards keyed by relation identity, using the same
     * declaration model family as transitions().
     *
     * @return array<string, mixed>
     */
    public function relationStateGuards(): array
    {
        return [];
    }

    /**
     * Opt-in tenancy (D-C). Tenant-required panels fail closed on non-aware resources.
     */
    public function tenantAware(): bool
    {
        return false;
    }

    public function versionField(): ?string
    {
        return $this->versionField;
    }

    public function relations(): array
    {
        return $this->relationManagers();
    }

    public function relationManagers(): array
    {
        return [];
    }

    public function getInfolist(): ?Infolist
    {
        return $this->infolist(new Infolist);
    }

    public function infolist(Infolist $infolist): ?Infolist
    {
        $form = $this->getForm();
        if ($form) {
            $entries = [];
            foreach ($this->infolistFormFields($form->toSchema()['fields'] ?? []) as $field) {
                $entries[] = TextEntry::make($field['name'])
                    ->label($field['label'] ?? $field['name']);
            }

            return $infolist->schema($entries);
        }

        return null;
    }

    /** @return iterable<array{name: string, label?: string}> */
    private function infolistFormFields(array $fields): iterable
    {
        foreach ($fields as $field) {
            if (isset($field['name'])) {
                yield $field;
            } elseif (! ($field['hidden'] ?? false) && ($field['visibleWhen'] ?? true)) {
                yield from $this->infolistFormFields($field['fields'] ?? []);
                foreach ($field['tabs'] ?? [] as $tab) {
                    if ($tab['visibleWhen'] ?? true) {
                        yield from $this->infolistFormFields($tab['fields'] ?? []);
                    }
                }
            }
        }
    }

    /**
     * Opt-in global search configuration (Phase 12). Declare a
     * `globalSearch(): GlobalSearch` method to make the resource appear in
     * `GET /api/global-search` results; resources without it stay out.
     */
    public function getGlobalSearch(): ?GlobalSearch
    {
        return $this->globalSearch();
    }

    public function globalSearch(): ?GlobalSearch
    {
        return null;
    }

    /**
     * Opt-in nested-resource declaration (Phase 13). Declare a
     * `nested(): NestedResource` method to mount this resource under a
     * parent resource slug with parent-scoped queries and FK injection.
     */
    public function getNested(): ?NestedResource
    {
        return $this->nested();
    }

    public function nested(): ?NestedResource
    {
        return null;
    }

    public function isNested(): bool
    {
        $nested = $this->getNested();

        return $nested !== null && $nested->parentRelationship() !== '';
    }

    public function getRelation(string $name): ?Relation
    {
        foreach ($this->relations() as $relation) {
            // Support\Relation exposes name(); RelationManager exposes the
            // slug property for the same concept.
            $relationName = $relation instanceof RelationManager
                ? $relation->slug
                : $relation->name();

            if ($relationName === $name) {
                return $relation instanceof RelationManager
                    ? null
                    : $relation;
            }
        }

        return null;
    }

    /**
     * Define media conversions for FileUpload fields.
     *
     * @return array<string, array<string, callable>>
     *
     * Example:
     * [
     *     'avatar' => [
     *         'thumb' => fn(\Spatie\MediaLibrary\Conversions\Conversion $c) => $c->crop(64, 64)->nonQueued(),
     *     ],
     * ]
     */
    public function mediaConversions(): array
    {
        return [];
    }

    public function showOnDashboard(): bool
    {
        return true;
    }

    public function beforeSave(array $data, ?Form $form, ?Model $record): array
    {
        return $data;
    }

    public function beforeCreate(array $data, ?Form $form): array
    {
        return $data;
    }

    public function afterCreate(Model $record): void {}

    public function beforeUpdate(Model $record, array $data, ?Form $form): array
    {
        return $data;
    }

    public function afterUpdate(Model $record): void {}

    public function beforeDelete(Model $record): void {}

    public function afterDelete(Model $record): void {}

    public function afterSave(Model $record): void {}

    public function validationRules(?Model $record, ?Form $form): array
    {
        return [];
    }
}
