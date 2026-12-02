# Quick Start

Use the [installation guide](installation.md) to add Panelume Core to a local Laravel app from an authorized source checkout.

## 1. Install Panelume

If the installer has yet to run, execute this command in the Laravel app:

```bash
php artisan panelume:install
```

The installer publishes the configuration and browser assets and runs pending migrations. Panelume provides bundled login routes for the admin panel. Run `php artisan panelume:auth` when you want to publish the authentication scaffolding for customization.

Create an operator account with `php artisan panelume:make-user` and grant the operator panel access and the required resource abilities. See the [panel access configuration guide](https://github.com/kefyusuf/panelume/blob/main/docs/panel-access-configuration.md).

## 2. Create a Resource

Generate a resource from an existing model:

```bash
php artisan panelume:from-model User
```

Or create one manually in `app/Panelume/Resources/UserResource.php`:

```php
<?php

namespace App\Panelume\Resources;

use App\Models\User;
use Panelume\Forms\Fields\TextInput;
use Panelume\Forms\Form;
use Panelume\Infolists\Entries\TextEntry;
use Panelume\Infolists\Infolist;
use Panelume\Resources\Resource;
use Panelume\Tables\Columns\DateColumn;
use Panelume\Tables\Columns\TextColumn;
use Panelume\Tables\Table;

class UserResource extends Resource
{
    protected string $model = User::class;
    protected string $slug = 'users';
    protected string $navigationLabel = 'Users';

    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('id')->sortable(),
            TextColumn::make('name')->sortable()->searchable(),
            TextColumn::make('email')->searchable(),
            DateColumn::make('created_at'),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('name')->required(),
            TextInput::make('email')->required()->email(),
        ]);
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            TextEntry::make('name'),
            TextEntry::make('email'),
        ])->columns(2);
    }
}
```

For an account editor, grant `viewAny`, `view`, and `update` on the user resource. Create operators with `panelume:make-user` and use the authentication flows to manage passwords.

## 3. Serve the App

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

Open [the local admin login](http://127.0.0.1:8000/admin/login) and visit `/admin/users` with an authorized account.

## What's Next?

| Topic | Guide |
|-------|-------|
| Resource configuration | [resources.md](resources.md) |
| Table columns & filters | [tables.md](tables.md) |
| Form fields & validation | [forms.md](forms.md) |
| Custom actions | [actions.md](actions.md) |
| Dashboard widgets | [dashboard.md](dashboard.md) |
| Multi-panel setup | [multi-panel.md](multi-panel.md) |
| Deployment | [deployment.md](deployment.md) |
