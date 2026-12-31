# Resources

A resource connects an Eloquent model to Panelume.

## Basic Resource

```php
use Panelume\Resources\Resource;
use Panelume\Tables\Table;
use Panelume\Forms\Form;
use Panelume\Infolists\Infolist;

class UserResource extends Resource
{
    protected string $model = User::class;
    protected string $slug = 'users';
    protected string $navigationLabel = 'Users';

    public function table(Table $table): Table
    {
        return $table->columns([...]);
    }

    public function form(Form $form): Form
    {
        return $form->schema([...]);
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([...])->columns(2);
    }
}
```

## Registration

Resources are auto-discovered by the service provider. Register manually:

```php
$registry->register(new UserResource());
```

## Declarative YAML Resources (no PHP)

Drop a `*.yaml` file into `app/Panelume/Resources` and it becomes a resource —
no PHP class needed. Generate one from a model:

```bash
php artisan panelume:from-model User --format=yaml
```

```yaml
# app/Panelume/Resources/users.yaml
model: App\Models\User
slug: users
columns:
    - { type: text, name: name, sortable: true, searchable: true }
    - { type: date, name: created_at, sortable: true }
    - { type: badge, name: status }
fields:
    - { type: text, name: name, required: true }
    - { type: email, name: email, required: true }
    - { type: select, name: role, options: { admin: Admin, editor: Editor } }
    - { type: toggle, name: is_active }
validation:
    email: required|email|unique:users,email
```

A file holds one definition, a YAML list of them, or a `resources:` key
listing them. Column types: `text` (default), `date`, `badge`, `boolean`
(`sortable`/`searchable` apply). Field types: `text`, `email`, `password`,
`number`, `textarea`, `select`, `checkbox`, `toggle`, `date`, `datetime`
(common options: `label`, `required`, `disabled`, `readonly`, `hint`,
`placeholder`, `default`). Definitions are compiled by
`Panelume\Resources\ArrayResource`; invalid files or unknown types fail
loudly at boot, exactly like malformed PHP resources. For behavior beyond the
declarative vocabulary (actions, transitions, hooks, relations), write a PHP
resource class — the YAML path is for standard CRUD.

## Navigation

```php
protected string $navigationLabel = 'Users';
protected ?string $navigationGroup = 'User Management';
```

Navigation is filtered by panel-scoped permissions when running in multi-panel mode.

## Lifecycle Hooks

```php
class UserResource extends Resource
{
    // Before hooks
    public function beforeCreate(array $data, ?Form $form): array { /* modify data */ }
    public function beforeUpdate(Model $record, array $data, ?Form $form): array { /* modify data */ }
    public function beforeDelete(Model $record): void { /* pre-delete logic */ }

    // After hooks
    public function afterCreate(Model $record): void { /* post-create logic */ }
    public function afterUpdate(Model $record): void { /* post-update logic */ }
    public function afterDelete(Model $record): void { /* post-delete logic */ }
}
```

## Events

Lifecycle operations dispatch events:

| Event | When |
|-------|------|
| `Panelume\Events\ResourceCreated` | After record creation |
| `Panelume\Events\ResourceUpdated` | After record update |
| `Panelume\Events\ResourceDeleted` | After record deletion |

These are consumed by `AuditLogPlugin` for activity tracking.

## Panel-Scoped Registration

When using multi-panel, resources can be registered per panel:

```php
// config/fastpanel.php
'panels' => [
    'admin' => [
        'resources' => [
            UserResource::class,
            PostResource::class,
        ],
    ],
    'api' => [
        'resources' => [
            ApiUserResource::class,
        ],
    ],
],
```

## Infolist

Read-only detail view:

```php
use Panelume\Infolists\Entries\TextEntry;
use Panelume\Infolists\Entries\IconEntry;

public function infolist(Infolist $infolist): Infolist
{
    return $infolist->schema([
        TextEntry::make('name'),
        IconEntry::make('is_active')->boolean(),
    ])->columns(2);
}
```

See [infolist.md](infolist.md) for all entry types.

## Permissions

With [Spatie Permission](compatibility.md#permission-layering) configured, Core's `Panelume\Services\PermissionService` creates these permission records for a resource:

```
{panel_id}.{slug}.view_any
{panel_id}.{slug}.view
{panel_id}.{slug}.create
{panel_id}.{slug}.update
{panel_id}.{slug}.delete
```

Models that use soft deletes also get `restore` and `force_delete`. Without an explicit panel, the service uses `fastpanel` as the prefix. Assign the permissions to roles or users in your application; creating the records grants no access.

## Nested Resources (Phase 13)

Mount a child resource under a parent resource slug. Queries and writes are
parent-scoped; the child's parent foreign key is forced from the route.

```php
use Panelume\Resources\NestedResource;
use Panelume\Resources\Resource;

class TeamResource extends Resource
{
    protected string $model = Team::class;
    protected string $slug = 'teams';

    public function nested(): NestedResource
    {
        return NestedResource::under('orgs')->via('organization');
    }
}
```

| Surface | Path |
|---------|------|
| List | `GET /admin/orgs/{org}/teams` |
| Detail | `GET /admin/orgs/{org}/teams/{team}` |
| API list/create | `GET|POST /admin/api/orgs/{org}/teams` |
| API show/update/delete | `GET|PATCH|DELETE /admin/api/orgs/{org}/teams/{team}` |

- Nested resources stay out of top-level navigation unless
  `NestedResource::under(...)->showInNavigation()`.
- Parent record is resolved under tenant scope before any child query.
- Create payloads cannot re-parent: the route parent FK is injected after validation.
- Soft-delete restore/force-delete also works under the nested path.

See [Relationships](relationships.md) and the [API reference](api.md) for related endpoints.

## Model Analysis

Panelume can analyse Eloquent models to auto-generate resources:

```bash
php artisan panelume:from-model User
```

The `ModelAnalyzer` inspects columns, relationships, and casts to produce a skeleton resource.

## Typed resource hooks

Resources extending `Resource` should match the base signatures when overriding
`table(Table $table): Table`, `form(Form $form): ?Form`,
`infolist(Infolist $infolist): ?Infolist`,
`globalSearch(): ?GlobalSearch`, `nested(): ?NestedResource`, and
`relationManagers(): array`. Concrete non-null results are valid return types
for an optional hook. Update legacy hooks that used a different parameter list,
return declaration, or non-public visibility when upgrading. The
`getTable()`, `getForm()`, `getInfolist()` and discovery accessors still
resolve the corresponding resource builders.
