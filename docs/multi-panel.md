# Multi-Panel

Panelume supports multiple admin panels with independent routing, auth, and branding.

## Panel Definition

```php
use Panelume\Panel\Panel;

Panel::make('admin')
    ->path('admin')
    ->authConfig(['enabled' => true, 'guards' => ['web']])
    ->branding([
        'name' => 'Admin Panel',
        'logo' => '/images/logo.png',
        'colors' => ['primary' => '#6366f1'],
    ])
    ->resources([
        UserResource::class,
        PostResource::class,
    ]);
```

## Configuration

```php
// config/fastpanel.php
'panels' => [
    'admin' => [
        'path' => 'admin',
        'auth' => ['enabled' => true, 'guards' => ['web']],
        'branding' => ['name' => 'Admin Panel'],
    ],
    'api' => [
        'path' => 'api/admin',
        'auth' => ['enabled' => true, 'guards' => ['sanctum']],
        'branding' => ['name' => 'API Admin'],
    ],
],
```

## How It Works

1. `PanelBootstrapper` reads config and creates `Panel` instances
2. `PanelRouteRegistrar` registers API + view routes per panel
3. Routes use panel-scoped names (`admin.login`, `api.login`)
4. `ApplyPanelAuth` middleware resolves guard from panel config
5. Permissions use `{panel_id}.{slug}.{action}` naming

## Auth Guards

Panels can use different auth guards:

| Guard | Panel Type | Behavior |
|-------|-----------|----------|
| `web` | Admin | Session-based, redirects to login |
| `sanctum` | API | Token-based, returns 401 |
| disabled | Public | No auth middleware applied |

## Branding Per Panel

```php
'branding' => [
    'name' => 'Admin',
    'logo' => '/admin/logo.png',
    'colors' => [
        'primary' => '#6366f1',
        'sidebar' => '#1e293b',
    ],
],
```
