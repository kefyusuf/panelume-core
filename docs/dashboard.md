# Dashboard & Widgets

Panelume provides a dashboard system with configurable widget types, user-persistable layouts, and auto-refresh via SSE.

## Dashboard Manager

```php
use Panelume\Dashboard\DashboardManager;

$manager = app(DashboardManager::class);
$manager->register(new StatWidget('total_users', 'Total Users', fn () => User::count()));
```

## Widget Types

| Widget | Type | Description |
|--------|------|-------------|
| `StatWidget` | `stat` | Single metric with label, trend, icon |
| `ChartWidget` | `chart` | Bar or line chart with datasets and labels |
| `RecentRecordsWidget` | `recent_records` | Latest records list |
| `RecentActionsWidget` | `recent_actions` | Audit log activity stream |

### Chart types

```php
use Panelume\Dashboard\Widgets\ChartWidget;

(new ChartWidget('orders-bar', 'Orders by day'))
    ->chartType('bar')
    ->labels(['Mon', 'Tue', 'Wed'])
    ->addDataset('Created', [3, 5, 2], '#3b82f6');

(new ChartWidget('revenue-line', 'Revenue trend'))
    ->chartType('line')
    ->labels(['W1', 'W2', 'W3', 'W4'])
    ->addDataset('Revenue', [10, 14, 9, 18], '#22c55e');

// Phase 14 — pie / doughnut (SVG, no Chart.js)
(new ChartWidget('status-pie', 'By status'))
    ->chartType('doughnut')
    ->labels(['open', 'paid'])
    ->addDataset('Status', [4, 11]);
```

`chartType` is `bar` (default), `line`, `pie`, or `doughnut`.

## Dashboard filters (Phase 14)

Shared filters re-query every filter-aware widget. Schema uses normal form fields:

```php
use Panelume\Dashboard\DashboardManager;
use Panelume\Forms\Fields\DateRangePicker;
use Panelume\Forms\Form;

app(DashboardManager::class)->filters()->formUsing(
    fn (Form $form) => $form->schema([
        DateRangePicker::make('start')->label('From'),
        DateRangePicker::make('end')->label('To'),
    ])
);
```

- `GET /api/dashboard?filters={"start":"2026-01-01","end":"2026-01-31"}` renders widgets with those values.
- Persisted via `layout.filters` on `PUT /api/dashboard/layout`.
- Lit UI shows a filter bar with deferred **Apply / Reset**.

Built-in widgets honor `start`/`end` on `created_at` (override with `->dateColumn(...)`).
Custom widgets: implement `AcceptsDashboardFilters` or use `StatWidget` with a 1-arg callback / `ChartWidget::dataUsing()`.

## Table widget (Phase 14)

```php
use Panelume\Dashboard\Widgets\TableWidget;

(new TableWidget('latest_orders', 'Latest orders', Order::class))
    ->columns(['id', 'status', 'amount'])
    ->limit(8)
    ->dateColumn('created_at');
```

## Widget Refresh Interval

Each widget can declare an auto-refresh interval (in seconds). Set to `0` (default) for no auto-refresh:

```php
$widget = new StatWidget('active_users', 'Active Users', fn () => User::where('active', true)->count());
$widget->setRefreshInterval(30); // refresh every 30 seconds
```

Widgets with a refresh interval receive SSE push events on the `dashboard.{user_id}.{panel}` channel.

## Dashboard Layout Persistence

User dashboard layouts are persisted in the `dashboard_layouts` table. Each layout maps a user + panel to a JSON configuration:

```json
{
  "widgets": [
    {"id": "total_users", "x": 0, "y": 0, "w": 1, "h": 1},
    {"id": "monthly_chart", "x": 1, "y": 0, "w": 2, "h": 2}
  ],
  "hidden": []
}
```

### API

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/dashboard` | List all widgets (with layout if persisted) |
| PUT | `/api/dashboard/layout` | Save user's dashboard layout |

The layout endpoint accepts:

```json
{
  "panel_id": "admin",
  "layout": {
    "widgets": [{"id": "...", "x": 0, "y": 0, "w": 1, "h": 1}],
    "hidden": []
  }
}
```

## SSE Auto-Refresh

The `DashboardManager::emitRefresh()` method pushes refresh events to connected SSE clients:

```php
$manager->emitRefresh($userId, $panelId);
```

This triggers re-rendering of affected widgets on the frontend.

## Widget Registration

Widgets are registered in `PanelumeServiceProvider::registerDefaultWidgets()`. For each registered resource, a `StatWidget` and `RecentRecordsWidget` are automatically created:

```php
foreach ($registry->all() as $resource) {
    $manager->register(new StatWidget("total_{$slug}", 'Total '.ucfirst($slug), fn () => $modelClass::count()));
    $manager->register(new RecentRecordsWidget("recent_{$slug}", 'Recent '.ucfirst($slug), $modelClass, 'name'));
}
```

## Frontend

The `<fp-dashboard>` Lit component renders widgets in a responsive grid:

```html
<fp-dashboard
  widgets='[{"type":"stat","label":"Users","value":1234}]'
  columns="3">
</fp-dashboard>
```

The component uses a state machine: `loading -> ready | error` with retry support. When layout editing is enabled (`fastpanel.dashboard.editable_layout`), users can drag and rearrange widgets.
