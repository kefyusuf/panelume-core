# Plugin Authoring Guide

Panelume plugins extend admin panels with custom routes, middleware, UI, and lifecycle hooks. This guide covers how to create, register, and distribute plugins.

## Plugin Contract

Every plugin must implement `Panelume\Contracts\Plugin`. Use `Panelume\Plugins\BasePlugin` to get default no-op implementations:

```php
use Panelume\Plugins\BasePlugin;

class MyPlugin extends BasePlugin
{
    public function name(): string { return 'my-plugin'; }
    public function version(): string { return '1.0.0'; }
    public function description(): string { return 'Does something useful.'; }
}
```

### Interface Methods

| Method | Purpose |
|--------|---------|
| `name()` | Unique plugin identifier (kebab-case) |
| `version()` | SemVer string |
| `description()` | One-line summary |
| `register()` | Service container bindings |
| `boot(Kernel)` | Register routes, middleware, views |
| `modifySchema(array, slug)` | Modify resource schema |
| `modifyQuery(Builder, slug)` | Scope resource queries |
| `modifyAction(array, slug)` | Authorize/amend actions |
| `navigationItems()` | Return nav entries |
| `configSchema()` | Config UI form fields |

## Package Structure

```
packages/my-plugin/
├── composer.json
├── README.md
├── src/
│   ├── MyPlugin.php           # Plugin class (extends BasePlugin)
│   ├── MyServiceProvider.php   # Laravel service provider
│   ├── MyService.php           # Business logic
│   ├── Http/
│   │   ├── Controllers/
│   │   └── Middleware/
│   ├── Console/
│   │   └── MyCommand.php
│   └── ...
├── database/migrations/
├── resources/
│   ├── views/
│   └── lang/
└── tests/
```

## Service Provider

Register your plugin with `PluginRegistry` in the service provider's `boot()`:

```php
class MyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MyService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'fastpanel-my-plugin');

        if (class_exists(PluginRegistry::class)) {
            app(PluginRegistry::class)->registerPlugin(app(MyPlugin::class));
        }
    }
}
```

## Route Registration

Register routes per-panel using `PanelRegistry`. Respect panel middleware and prefix:

```php
public function boot(Kernel $kernel): void
{
    $panelRegistry = app(PanelRegistry::class);
    foreach ($panelRegistry->all() as $panel) {
        $this->registerPanelRoutes($panel);
    }
}

private function registerPanelRoutes(Panel $panel): void
{
    $prefix = $panel->prefix;
    $middleware = array_map(function ($m) {
        return $m === 'auth' || str_starts_with($m, 'auth:')
            ? ApplyPanelAuth::class
            : $m;
    }, $panel->middleware);

    Route::middleware($middleware)->prefix($prefix)->group(function () {
        Route::get('/api/my-endpoint', [MyController::class, 'index']);
    });
}
```

## Lifecycle Hooks

### modifySchema

Modify a resource's schema (fields, columns, actions) at runtime:

```php
public function modifySchema(array $schema, string $resourceSlug): array
{
    if ($resourceSlug === 'users') {
        $schema['fields'][] = ['name' => 'extra_field', 'type' => 'text'];
    }
    return $schema;
}
```

### modifyAction

Authorize or modify resource actions:

```php
public function modifyAction(array $actionSchema, string $resourceSlug): array
{
    $actionSchema['authorized'] = $user->can('custom.permission');
    return $actionSchema;
}
```

### modifyQuery

Scope resource queries:

```php
public function modifyQuery(Builder $query, string $resourceSlug): Builder
{
    return $query->where('tenant_id', tenant()->id);
}
```

## Navigation

Return navigation items from `navigationItems()`:

```php
public function navigationItems(): array
{
    return [
        [
            'label' => 'My Plugin',
            'slug' => 'my-plugin',
            'url' => '/admin/my-plugin',
            'group' => 'Settings',
        ],
    ];
}
```

## Config Schema

Expose a dynamic configuration UI:

```php
public function configSchema(): array
{
    return [
        [
            'name' => 'api_key',
            'type' => 'text',
            'label' => 'API Key',
            'required' => true,
        ],
        [
            'name' => 'notifications_enabled',
            'type' => 'boolean',
            'label' => 'Enable Notifications',
            'default' => true,
        ],
    ];
}
```

## Reference Plugins

### panelume/impersonate

User impersonation for admin panels. Adds routes to start/leave impersonation sessions:

- `POST /admin/api/users/{id}/impersonate`
- `POST /admin/api/users/leave-impersonation`

Gated by `fastpanel.users.impersonate` permission. Uses session-based impersonation with `ImpersonateMiddleware`.

### panelume/2fa

Two-factor authentication via TOTP (Google Authenticator). Adds routes:

- `GET /admin/2fa/setup` — generate secret + QR code
- `POST /admin/2fa/verify` — verify code and enable
- `POST /admin/2fa/disable` — disable 2FA

Secrets and recovery codes are encrypted using Laravel's `Crypt` facade.

## Marketplace Commands

Panelume provides Artisan commands to manage plugins:

| Command | Description |
|---------|-------------|
| `panelume:plugin list` | List all registered plugins |
| `panelume:plugin search <term>` | Search Packagist for `fastpanel-plugin` type packages |
| `panelume:plugin install <vendor/package>` | Install a plugin via Composer |
| `panelume:plugin remove <vendor/package>` | Remove a plugin via Composer |
| `panelume:plugin update <vendor/package>` | Update a plugin to the latest version |

### Install Flow

```bash
php artisan panelume:plugin search fastpanel-2fa
php artisan panelume:plugin install panelume/2fa
```

The install command:
1. Runs `composer require <vendor/package>`
2. Records the installation in `fastpanel_plugin_states`
3. Calls `install()` on the plugin if the method exists

### Optional Hooks

Plugins can optionally implement `install()` and `uninstall()` methods for migration / config publishing:

```php
class MyPlugin extends BasePlugin
{
    public function install(): void
    {
        // Run migrations, publish config, etc.
        artisan('migrate');
    }

    public function uninstall(): void
    {
        // Cleanup
    }
}
```

## Distribution

1. Publish to Packagist under the `fastpanel` vendor
2. Set package type to `fastpanel-plugin` in `composer.json`
3. Add `extra.fastpanel.plugins` with the plugin class name:

```json
{
    "type": "fastpanel-plugin",
    "extra": {
        "fastpanel": {
            "plugins": ["Vendor\\Package\\MyPlugin"]
        }
    }
}
```

The plugin is auto-discovered via Composer's `installed.json`. The marketplace also supports searching Packagist by `type:fastpanel-plugin` filter.
