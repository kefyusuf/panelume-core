# Audit Log

Activity tracking for resource CRUD operations with automatic logging and API access.

## Architecture

- **`Activity` model** — stores log entries in `fastpanel_activities` table
- **`ActivityLogger`** — service class that writes activities
- **Event listeners** — `LogResourceCreated`, `LogResourceUpdated`, `LogResourceDeleted`
- **`AuditLogPlugin`** — registers listeners and configures logging
- **`ActivityController`** — REST API for querying audit logs

## How It Works

Resource CRUD events are dispatched automatically:

1. Resource created → `ResourceCreated` event
2. Resource updated → `ResourceUpdated` event
3. Resource deleted → `ResourceDeleted` event

Event listeners call `ActivityLogger::log()` to persist the activity.

## Hidden Resource Attributes

Resource create and update entries omit top-level attributes in the record's Eloquent `$hidden` list. The logger filters update `original` and `changes` before computing `diff`. The serialized record follows Eloquent's visibility rules. Review any nested values and custom audit payloads in application code.

### Existing audit records

The logger applies this behavior to new writes. For earlier `created` and `updated` entries, use a restricted read-only review of `fastpanel_activities`. Match each resource to its model's hidden keys at the time of the event and count occurrences in `data`, `original`, `changes`, and `diff`. Keep the payload values out of queries returned to operators, exports, and issue reports.

Handle confirmed matches as an owner-managed remediation. Preserve the audit event metadata and visible fields while removing the affected keys. Invalidate any exposed credentials and review retained copies or exports under the application's retention policy.

## Write Failure Policy

If an audit write raises an exception, `ActivityLogger` returns `null` and the main operation can continue. A write inside an existing transaction uses a savepoint so the failed insert can be rolled back independently.

Panelume emits `fastpanel.audit.write_failed` at warning level through the application's Laravel logging channel. The warning includes only a fixed `source` field (`resource` or `auth`). It omits record and user data, credentials, and exception details. Route the application log to a destination independent of the audit database, and monitor for this warning as an indication that audit history may be incomplete.

The first failure is reported immediately. Repeated failures emit at most one warning per source every 60 seconds within the same application instance. Deployments with multiple workers or a fresh application instance per request can aggregate or deduplicate warnings in their monitoring system. If the logging channel also fails, the main operation can still continue.

## AuditLogPlugin

```php
use Panelume\Plugins\AuditLogPlugin;

$plugin = AuditLogPlugin::make()
    ->logEvents(['created', 'updated', 'deleted'])
    ->register($registry);
```

## Auth Event Logging

Panelume can automatically log authentication events to the audit trail.

### Configuration

```php
// config/fastpanel.php
'audit' => [
    'auth_events' => env('FASTPANEL_AUDIT_AUTH_EVENTS', true),
],
```

Set `FASTPANEL_AUDIT_AUTH_EVENTS=false` or `fastpanel.audit.auth_events` to `false` to disable.

### Tracked Events

| Laravel Event | Action | Description |
|---------------|--------|-------------|
| `Illuminate\Auth\Events\Login` | `auth.login` | User logged in |
| `Illuminate\Auth\Events\Logout` | `auth.logout` | User logged out |
| `Illuminate\Auth\Events\Failed` | `auth.login_failed` | Failed login attempt |
| `Illuminate\Auth\Events\PasswordReset` | `auth.password_reset` | Password reset completed |

### Listener Classes

- `Panelume\Listeners\Auth\LogLoginListener`
- `Panelume\Listeners\Auth\LogLogoutListener`
- `Panelume\Listeners\Auth\LogFailedLoginListener`
- `Panelume\Listeners\Auth\LogPasswordResetListener`

Each auth activity is stored with `resource_slug = 'auth'` and `action` set to the action name listed above. The `record_id` and `user_id` both reference the authenticated user's ID.

## API

Audit access requires the `viewFastPanelAudit` ability. Both endpoints use the panel from trusted route metadata and the tenant from the configured tenancy adapter. With the default single-tenant adapter, audit reads use rows with a null tenant ID. A tenant-backed request without an active tenant returns 404. The panel filter can narrow results within the current panel.

New audit entries carry the active tenant ID. Managed resource writes and authentication events on Panelume routes carry the trusted panel ID. The migration preserves existing audit rows and leaves their tenant IDs unset. Tenant-backed panels see rows with their own tenant ID. Entries without a known panel remain available for privileged database review.

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/admin/api/activities` | List activities (paginated) |
| GET | `/admin/api/activities/{id}` | Get single activity |

### Query parameters (`index`)

| Param | Description |
|-------|-------------|
| `resource` | Resource slug (e.g. `orders`, `auth`) |
| `action` | Exact action (`created`, `updated`, `deleted`, `auth.login`, …) |
| `from` / `to` | Date bounds on `created_at` (inclusive) |
| `user_id` | Actor filter |
| `panel` | Exact match within the current panel |
| `per_page` | Page size (max 100) |

## Activity Data

Each activity record contains:

| Field | Description |
|-------|-------------|
| `log_name` | Event type (e.g., `created`, `updated`) |
| `description` | Human-readable summary |
| `subject_type` | Resource class name |
| `subject_id` | Resource ID |
| `causer_type` | User class name |
| `causer_id` | User ID |
| `properties` | JSON with before/after state changes |

## Frontend

The `<fp-activity-feed>` component renders recent activities from the API endpoint.
