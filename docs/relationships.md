# Relationships

Panelume handles Eloquent relationships at the table column level, form field level, and as dedicated relation manager tabs.

## Table Columns

### BelongsToColumn

Displays a related model attribute with auto-eager-loading.

```php
use Panelume\Tables\Columns\BelongsToColumn;

BelongsToColumn::make('user_id')
    ->relation('user')
    ->displayAttribute('name');
```

The column automatically adds `->with('user')` to the query.

### HasManyColumn

Displays a count badge via `->withCount()`.

```php
use Panelume\Tables\Columns\HasManyColumn;

HasManyColumn::make('comments')->relation('comments');
// Renders: "12 comments"
```

### CountColumn

A dedicated column for relationship counts:

```php
use Panelume\Tables\Columns\CountColumn;

CountColumn::make('likes_count')->relation('likes');
```

## Form Fields

### BelongsToSelect

Async searchable select for `belongsTo` relationships.

```php
use Panelume\Forms\Fields\BelongsToSelect;

BelongsToSelect::make('user_id')
    ->relation('user')
    ->model(User::class)
    ->displayAttribute('name');
```

### BelongsToManySelect

Multi-select for `belongsToMany` relationships.

```php
use Panelume\Forms\Fields\BelongsToManySelect;

BelongsToManySelect::make('roles')
    ->relation('roles')
    ->model(Role::class)
    ->displayAttribute('name');
```

## Relation Managers

Relation managers provide nested CRUD tabs on a resource detail page. Extend `Panelume\Relations\RelationManager`.

```php
use Panelume\Forms\Fields\SelectInput;
use Panelume\Forms\Fields\TextInput;
use Panelume\Forms\Form;
use Panelume\Relations\RelationManager;
use Panelume\Tables\Columns\BadgeColumn;
use Panelume\Tables\Columns\TextColumn;
use Panelume\Tables\Table;

final class PostsRelationManager extends RelationManager
{
    public string $slug = 'posts';

    public string $relationship = 'posts';

    public function label(): string
    {
        return 'Posts';
    }

    public function table(): Table
    {
        return (new Table)->columns([
            TextColumn::make('title')->label('Title')->searchable()->sortable(),
            BadgeColumn::make('status')
                ->label('Status')
                ->colors([
                    'draft' => 'gray',
                    'published' => 'success',
                    'archived' => 'danger',
                ])
                ->defaultColor('gray'),
        ]);
    }

    public function form(): Form
    {
        return (new Form)->schema([
            TextInput::make('title')->label('Title')->required(),
            SelectInput::make('status')
                ->label('Status')
                ->options([
                    'draft' => 'Draft',
                    'published' => 'Published',
                    'archived' => 'Archived',
                ])
                ->required(),
        ]);
    }
}
```

Resources that expose relation managers should implement `Panelume\Contracts\HasRelationManagers`:

```php
use Panelume\Contracts\HasRelationManagers;

final class UserResource extends Resource implements HasRelationManagers
{
    public function relations(): array
    {
        return [new PostsRelationManager];
    }
}
```

## Example: User -> Posts

The playground demo ships with `UserResource` exposing a `posts` relation manager backed by `User::posts()` and `Post::user()`.

Schema excerpt:

```json
{
  "relations": [
    {
      "slug": "posts",
      "label": "Posts",
      "schema": {
        "table": {
          "columns": [
            {
              "name": "status",
              "type": "badge"
            }
          ]
        },
        "form": {
          "fields": [
            {
              "name": "title",
              "type": "text"
            }
          ]
        },
        "actions": []
      }
    }
  ]
}
```

## API Endpoints

All relation endpoints are panel-aware and inherit the panel prefix plus auth middleware from `PanelRouteRegistrar`.

| Method | Path | Behavior |
| --- | --- | --- |
| `GET` | `/admin/api/{resource}/{id}/relations/{relation}` | Paginated related record list with table filters/sort/search support. |
| `POST` | `/admin/api/{resource}/{id}/relations/{relation}` | Create a new related record. Returns `201`. |
| `PATCH` | `/admin/api/{resource}/{id}/relations/{relation}/{relId}` | Update a related record. Returns `200`. |
| `DELETE` | `/admin/api/{resource}/{id}/relations/{relation}/{relId}` | Delete or detach a related record. Returns `204`. |
