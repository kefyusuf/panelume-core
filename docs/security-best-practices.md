# Security Best Practices

## Authentication & Authorization

### Enforced Endpoint Authorization

Panelume enforces authorization on every resource endpoint through Laravel's Gate. Requests that lack the matching ability return `403`.

| Endpoint | Required ability | Evaluated against |
|----------|------------------|-------------------|
| `GET /api/{resource}` | `viewAny` | Model class |
| `GET /api/{resource}/{id}` | `view` | Record |
| `POST /api/{resource}` | `create` | Model class |
| `PATCH /api/{resource}/{id}` | `update` | Record |
| `DELETE /api/{resource}/{id}` | `delete` | Record |
| `GET /api/{resource}/export/*` | `viewAny` | Model class |
| `POST /api/{resource}/bulk-delete` | `delete` | Each record (all-or-nothing) |
| `POST /api/plugins/{name}/toggle` | `manageFastPanelPlugins` | Gate only |
| `POST /api/plugins/{name}/config` | `manageFastPanelPlugins` | Gate only |
| `POST /api/themes`, `PUT /api/themes/{id}`, `DELETE /api/themes/{id}`, `POST /api/themes/{id}/apply`, `POST /api/themes/import` | `manageFastPanelThemes` | Gate only |

Abilities resolve in this order:

1. **Super Admin bypass** — users with the role configured in `fastpanel.permissions.super_admin_role` (default `Super Admin`) pass all checks.
2. **Spatie permission** — if the user has `{panel}.{slug}.{ability}` (for example `admin.users.view_any`), the check passes.
3. **Policy or Gate definition** — standard Laravel policies for the model, or plain `Gate::define` calls.

If none of these grant the ability, the request returns `403`. When upgrading from an earlier version that did not guard read endpoints, define these abilities for the roles that need access.

Plugin management is gated by a plain ability with no model. Grant it explicitly, for example:

```php
// In AppServiceProvider
use Illuminate\Support\Facades\Gate;

Gate::define('manageFastPanelPlugins', fn ($user) => $user->hasRole('Super Admin'));
```

AI endpoints (`/api/ai/*`) are additionally rate limited by `fastpanel.ai.rate_limit` (default `10,1`; override with `FASTPANEL_AI_RATE_LIMIT`), independent of authorization.

Schema responses are served with `Cache-Control: private` and ETag revalidation; they must never be stored by shared caches or CDNs.

### Rate Limiting

Apply rate limiting to all admin API routes:

```php
// In AppServiceProvider or a middleware
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

RateLimiter::for('fastpanel', function (Request $request) {
    return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
});
```

Add `throttle:fastpanel` to the panel's middleware alongside its existing auth and session or API middleware.

### Session Security

- Use `httpOnly`, `secure`, and `SameSite` cookies in production
- Set `SESSION_DRIVER=redis` for better performance and atomic operations
- Regenerate session ID on login: `session()->regenerate()`

### Password Policies

Panelume auth scaffolding enforces:
- Minimum 8 characters (`min:8`)
- Confirmation match (`confirmed`)
- Hashed via Laravel's Bcrypt/Argon2

Recommend enforcing stronger policies:

```php
// In AppServiceProvider
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

Validator::extend('strong_password', function ($attribute, $value) {
    return preg_match('/[A-Z]/', $value)
        && preg_match('/[a-z]/', $value)
        && preg_match('/[0-9]/', $value);
});
```

## API Security

### CSRF Protection and headless authentication

The bundled browser client sends `X-CSRF-TOKEN` for session-backed panel requests. For a headless panel, the host application provides its token guard. In `config/fastpanel.php`, update the existing `panels.api` entry to map that guard to the `headless` channel. For example, if the application already configured a guard named `host-token`:

```php
'channel_guards' => [
    'headless' => ['host-token'],
],
```

The default headless guard list is empty. Keep the panel's authorization policy configured and grant the actor the endpoint's required abilities. The `accessFastPanel` Gate also applies to this panel; see [Sign in as an administrator](installation.md#sign-in-as-an-administrator) and match the panel ID `api` in its rule.

### CORS

Configure CORS in `config/cors.php` for production:

```php
return [
    'paths' => ['admin/api/*'],
    'allowed_origins' => [env('APP_URL')],
    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'],
    'allowed_headers' => ['Content-Type', 'X-CSRF-TOKEN', 'Authorization'],
    'supports_credentials' => true,
];
```

Never use `allowed_origins' => ['*']` in production.

### Input Validation

All Panelume CRUD endpoints validate input through the resource's form schema. For custom actions, always validate:

```php
public function someAction($record, array $data): ActionResult
{
    $validated = validator($data, [
        'reason' => 'required|string|max:500',
    ])->validate();

    // Safe to use $validated
}
```

### SQL Injection Prevention

Panelume uses Laravel's Eloquent and Query Builder exclusively. Never use raw `DB::statement()` or `whereRaw()` with user input unless parameterized:

```php
// ✅ Safe — Eloquent parameterizes automatically
User::where('email', $userInput)->get();

// ❌ Unsafe — raw concatenation
DB::select("SELECT * FROM users WHERE email = '{$userInput}'");
```

The table query builder uses parameterized bindings for all filter and search values.

### File Upload Security

When using the file upload field:

```php
FileUpload::make('avatar')
    ->accepted('image/jpeg', 'image/png', 'image/webp')
    ->maxSize(2048) // 2 MB
    ->directory('avatars'),
```

Set the accepted MIME types and size for the field. For an application-owned upload handler, also enforce those limits when validating the request.

### XSS Prevention

Escape user-provided text in custom views with Blade's `{{ }}` syntax. Sanitize user-provided HTML before rendering it.

## Infrastructure

### HTTPS

Force HTTPS in production:

```php
// In AppServiceProvider::boot()
if (app()->environment('production')) {
    \Illuminate\Support\Facades\URL::forceScheme('https');
}
```

### Environment Variables

Never commit `.env` to version control. Use `.env.example` with placeholder values.

### API Key Management

The AI drivers read their credentials from environment variables through `config/fastpanel.php`:

```dotenv
OPENAI_API_KEY=
ANTHROPIC_API_KEY=
GEMINI_API_KEY=
```

`FASTPANEL_AI_API_KEY` is the fallback for `OPENAI_API_KEY`. Set secrets through the application's secret configuration.

## Auditing

Authentication event logging is enabled by default. In `config/fastpanel.php`:

```php
'audit' => [
    'auth_events' => env('FASTPANEL_AUDIT_AUTH_EVENTS', true),
],
```

`FASTPANEL_AUDIT_AUTH_EVENTS` controls authentication event logging. See [Audit Logging](audit-log.md) for resource actions, sensitive payload fields, and access to the audit UI.

## Dependency Security

Run regularly:

```bash
composer audit                 # Check PHP dependency vulnerabilities
npm audit                      # Check JavaScript dependency vulnerabilities
```

## Reporting Vulnerabilities

If you discover a security vulnerability in Panelume, report it privately. Do not open a public issue with exploit details. Use [GitHub private vulnerability reporting](https://github.com/kefyusuf/panelume-core/security/advisories/new).
