# Installation

## Requirements

- PHP 8.3+
- Laravel 12 or 13. See [Compatibility](compatibility.md) for existing Laravel 11 installations.
- Composer 2.x
- A database supported by Laravel migrations. For a local SQLite app, enable PDO SQLite.

## Install into an existing Laravel application

```bash
composer require panelume/panelume:2.0.3
php artisan panelume:install
```

The installer publishes the bundled browser assets and configuration and runs the package migrations. For a fresh application, follow the [Starter installation guide](https://github.com/kefyusuf/panelume-starter/blob/main/docs/installation.md).

Synchronous exports for tenant-aware resources use the application's tenancy adapter. Configure it to resolve the active tenant from your application. In Core 2.0.3, requests without tenant context receive HTTP 403 before the export starts.

## Sign in as an administrator

Use an existing user from your application's trusted provisioning. To create a user for a disposable local app, run the following command and enter a password at the prompt.

```bash
php artisan panelume:make-user --name="Panel Admin" --email=admin@example.test
```

Core uses the host's `accessFastPanel` Gate to admit authenticated users. Define the Gate in `app/Providers/AppServiceProvider.php` using your application's administrator rule. In a disposable app with Laravel's default integer user IDs, look up the account you created.

```bash
php artisan tinker --execute="echo \App\Models\User::query()->where('email', 'admin@example.test')->value('id');"
```

Import `Illuminate\Support\Facades\Gate` and `Panelume\Panel\Panel`. Add this Gate to the provider's `boot()` method and replace `1` with the ID from your database.

```php
Gate::define('accessFastPanel', static fn ($user, Panel $panel): bool =>
    $panel->id === 'admin' && $user->getAuthIdentifier() === 1);
```

```bash
php artisan serve --host=127.0.0.1 --port=8000 --no-reload
```

Open [the login page](http://127.0.0.1:8000/admin/login) and sign in. The dashboard is available at `/admin/dashboard`. Define resource policies as you add application data to the panel.

## Quick Start

Create a resource from an existing Eloquent model:

```bash
php artisan panelume:from-model User
```

The generator writes the resource class to `app/Panelume/Resources`, which is
auto-discovered on boot — no manual registration needed.

Grant the administrator `viewAny` on your `User` model through a Laravel policy, then visit `/admin/users` in your browser.

## Vite Configuration

The bundled admin panel uses the assets published by the installer. For a custom Vite frontend, install the verified public UI with `npm install @panelume/ui@4.0.0`. Use Node.js 20.19 or later in the 20.x line, or 22.12 or later. Add the Panelume UI import to your `resources/js/app.js`:

```js
import '@panelume/ui';
```

Ensure your `vite.config.js` resolves the package:

```js
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
});
```

## Configuration

Publish config for full control:

```bash
php artisan vendor:publish --tag=fastpanel-config
```

Key options in `config/fastpanel.php`:

| Option | Default | Description |
|--------|---------|-------------|
| `prefix` | `admin` | URL prefix for all Panelume routes |
| `middleware` | `['web', 'auth']` | Route middleware stack |
| `mode` | `full` | `full` or `headless` (API only) |
| `resources` | `[]` | Resource class list for auto-registration |
| `panels` | `admin` and `api` | Panel definitions and channel guards |

## Troubleshooting

### Blank page or 500 error

Run the install command first:

```bash
php artisan panelume:install
```

### Assets not loading

Republish the compiled assets from the installed Composer package:

```bash
php artisan vendor:publish --tag=fastpanel-assets --force
```

### Schema endpoints slow

Clear stale compiled schemas after a resource change:

```bash
php artisan panelume:cache:clear --schema
```

See [caching.md](caching.md) for details.

### 401 on API routes

For the admin panel, use the bundled login route and grant the authenticated actor panel access. To publish auth scaffolding for customization, run `php artisan panelume:auth`. For a headless panel, configure the application's token guard and map it through `panels.api.channel_guards.headless`. See the [security guide](security-best-practices.md#api-security).

## Production Deployment

See the [deployment guide](deployment.md) for shared hosting, Docker, Forge, and Vapor setup.

## Scaffold panel classes and users

The resource example uses an existing `Product` model.

```bash
php artisan panelume:make-resource Product --model=Product
php artisan panelume:make-widget Revenue
php artisan panelume:make-relation-manager Products
php artisan panelume:make-action Approve
php artisan panelume:make-panel Backoffice
php artisan panelume:make-user --name="Panel Operator" --email=operator@example.com
```

Class scaffolds are written under `app/Panelume` and preserve existing files
unless you pass `--force`. Configure the generated panel's resources, pages and
access policy before registering it. The user command prompts for a password
and uses the Eloquent authentication model configured for `--guard` (`web`
by default). Grant panel access through the application's authorization rules.

`panelume:from-model` generates a policy only with `--policy`. Its policy
stub denies access until you define the application's authorization rules.
