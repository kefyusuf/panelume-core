# Notifications

Panelume ships a built-in notification system: every notification is **persisted to the database** (so users can re-read them after a page reload) and **pushed in real-time via SSE** (so they appear without a refresh).

## Overview

When `PanelumeNotification::notify()` is called, two things happen:

1. A row is inserted into the `fastpanel_notifications` table.
2. A `NotificationCreated` event fires on `PrivateChannel('fastpanel.notifications.{user_id}')`, which the SSE bridge delivers to the browser.

The frontend `<fp-notification-center>` component receives the event and shows a toast, then refreshes the unread badge.

## Schema

The `fastpanel_notifications` table:

| Column      | Type           | Notes                                                    |
|-------------|----------------|----------------------------------------------------------|
| `id`        | `bigint`       | Auto-increment primary key                               |
| `user_id`   | `bigint`       | Foreign key to the user model                            |
| `type`      | `string`       | `info`, `success`, `warning`, `error` (or custom)         |
| `title`     | `string`       | Short headline (max ~120 chars)                          |
| `body`      | `text?`        | Optional longer message                                   |
| `data`      | `json?`        | Optional structured payload (array)                      |
| `read_at`   | `datetime?`    | Null = unread, set = read                                |
| `created_at`| `datetime`     |                                                          |
| `updated_at`| `datetime`     |                                                          |

Indexes:
- `(user_id, created_at)` — list pagination
- `(user_id, read_at)` — unread count

## Model API

```php
use Panelume\Models\PanelumeNotification;

PanelumeNotification::notify(
    userId: $user->id,
    type: 'success',
    title: 'Profile updated',
    body: 'Your changes have been saved.',
    data: ['url' => '/admin/profile'],
);
```

The `notify()` static factory accepts an `int $userId` and returns the created `PanelumeNotification` model.

### Properties

```php
$notification = PanelumeNotification::find(42);

$notification->id;          // int
$notification->user_id;     // int
$notification->type;        // string
$notification->title;       // string
$notification->body;        // string|null
$notification->data;        // array|null  (auto-cast from JSON)
$notification->read_at;     // Carbon|null (auto-cast)
$notification->created_at;  // Carbon
```

### Relations

```php
$notification->user;  // BelongsTo — the User model from your auth config
```

## HTTP Endpoints

All endpoints live under the configured panel prefix (default `admin`).

| Method | Path                                          | Purpose                            |
|--------|-----------------------------------------------|------------------------------------|
| GET    | `/admin/api/notifications`                    | Paginated list (`?per_page=20`)    |
| POST   | `/admin/api/notifications/{id}/read`          | Mark single as read                |
| POST   | `/admin/api/notifications/read-all`           | Mark all current user's as read    |
| GET    | `/admin/api/notifications/unread-count`       | Unread count for badge             |

All endpoints require authentication via the panel middleware (`web` + `auth` by default).

### Example: list notifications

```php
$response = Http::get('/admin/api/notifications?per_page=20');
// {
//   "notifications": [...],
//   "total": 42,
//   "per_page": 20,
//   "current_page": 1,
//   "last_page": 3
// }
```

## SSE Push

Notifications are pushed via Laravel's broadcast system:

- **Event:** `Panelume\Events\NotificationCreated`
- **Channel:** `PrivateChannel('fastpanel.notifications.{user_id}')`
- **Broadcast driver:** whatever you configured (log, pusher, redis, etc.)

In addition to the broadcast event, `EventListenerRegistrar` also pushes the event to `SseEventBus` (the in-process bus consumed by `/api/sse/notifications`). When the broadcast driver is `log` or absent, `SseEventBus` is the only real-time path.

See `docs/sse-deployment.md` for production infrastructure setup (FPM workers, Nginx buffering, Octane).

## Automatic Notifications

You don't always have to call `PanelumeNotification::notify()` yourself. Panelume auto-emits notifications in two common cases:

### 1. Resource actions (synchronous)

Every `Action::handle()` execution flows through `ResourceActionExecutionHandler`, which calls `notifySingleResult()` for single-record actions and `notifyBulkResult()` for bulk actions. The user gets a success/error notification without any extra code.

```php
// In a Resource class
public function actions(Action $action): array
{
    return [
        Action::make('approve')
            ->label('Approve')
            ->handle(fn($record) => $record->update(['status' => 'approved'])),
        // ^ After handle() runs, the user gets a success notification automatically.
    ];
}
```

### 2. Queued jobs (asynchronous)

`TrackedJob` automatically emits notifications on job progress, completion, and failure. The notification is delivered when the job's status changes.

## Frontend Component

The `<fp-notification-center>` Lit component handles rendering:

- Unread count badge (top-right)
- Dropdown list on click
- Mark-single-read and mark-all-read actions
- Polling every 30s for unread count (SSE provides real-time updates when available)

Add the component to your panel layout:

```html
<fp-app-shell>
    @yield('content')
</fp-app-shell>
<fp-notification-center></fp-notification-center>
```

The component derives its API prefix from the active panel config (`/admin/...`, `/control/...`, etc.) — see Issue 1 release notes.

## Examples

### 1. Simple notification from a service

```php
namespace App\Services;

use Panelume\Models\PanelumeNotification;

class BillingService
{
    public function charge(User $user, Invoice $invoice): void
    {
        $user->charge($invoice->amount, $invoice->payment_method);

        PanelumeNotification::notify(
            userId: $user->id,
            type: 'success',
            title: 'Payment received',
            body: "Invoice #{$invoice->number} for \${$invoice->amount} paid successfully.",
            data: ['invoice_id' => $invoice->id, 'url' => "/admin/invoices/{$invoice->id}"],
        );
    }
}
```

### 2. Async notification from a queued job

```php
namespace App\Jobs;

use Panelume\Jobs\TrackedJob;

class GenerateReport extends TrackedJob
{
    public function handle(): void
    {
        $this->updateProgress(25, 'Fetching data...');
        // ... do work ...
        $this->updateProgress(75, 'Generating charts...');
        // ... more work ...
        $this->markCompleted('Report ready');
    }
}
```

`TrackedJob::markCompleted()` automatically emits a success notification with the given message (the notification's `data` payload contains `job_id`; pass a `url` via the notification itself if you need one in the toast).

### 3. Custom data payload

```php
PanelumeNotification::notify(
    userId: $user->id,
    type: 'warning',
    title: 'Subscription expiring soon',
    body: null,
    data: [
        'expires_at' => $user->subscription->ends_at->toIso8601String(),
        'days_left' => 3,
        'action_url' => '/admin/billing/renew',
        'action_label' => 'Renew now',
    ],
);
```

The frontend can read `data.action_url` / `data.action_label` to render a clickable action button in the toast.
