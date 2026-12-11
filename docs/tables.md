# Tables

## Columns

| Column | Description |
|--------|-------------|
| `TextColumn` | Text with label, alignment, placeholder, copyable, sticky |
| `DateColumn` | Date/time with format configuration |
| `BooleanColumn` | Yes/No or icon-based boolean display; optional inline `toggle()` |
| `ImageColumn` | Image thumbnail with size config |
| `BelongsToColumn` | Related model attribute with eager loading |
| `HasManyColumn` | Count badge via `withCount()` |
| `CountColumn` | Relationship count |
| `BadgeColumn` | State badge with value-to-color mapping |
| `IconColumn` | State icon with value-to-icon mapping |
| `ProgressColumn` | Progress bar with max, thresholds, optional label |

```php
use Panelume\Tables\Columns\TextColumn;
use Panelume\Tables\Columns\BadgeColumn;
use Panelume\Tables\Columns\BooleanColumn;
use Panelume\Tables\Columns\DateColumn;
use Panelume\Tables\Columns\IconColumn;

$table->columns([
    TextColumn::make('name')->sortable()->searchable()->copyable(),
    BadgeColumn::make('status')
        ->colors([
            'draft' => 'gray',
            'published' => 'success',
        ])
        ->defaultColor('gray'),
    IconColumn::make('is_featured')
        ->icons([
            1 => 'heroicon-o-star',
            0 => 'heroicon-o-minus-circle',
        ])
        ->defaultIcon('heroicon-o-minus-circle'),
    BooleanColumn::make('is_active'),
    DateColumn::make('created_at')->sortable()->format('d.m.Y'),
]);
```

## Column Features

### Alignment

```php
TextColumn::make('name')->alignment('left');   // left | center | right
```

### Sticky columns

```php
TextColumn::make('customer_name')->sticky();
```

### Progress column

```php
use Panelume\Tables\Columns\ProgressColumn;

ProgressColumn::make('completion')
    ->max(100)
    ->showLabel()
    ->thresholds([
        ['max' => 30, 'color' => '#ef4444'],
        ['max' => 70, 'color' => '#f59e0b'],
        ['max' => 100, 'color' => '#22c55e'],
    ]);
```

### Inline toggle

```php
BooleanColumn::make('is_active')->toggle();
```

PATCHes `{field: true|false}` to `/api/{resource}/{id}` (authorized like update). Distinct from column-visibility `toggleable()`.

### Placeholder

```php
TextColumn::make('email')->placeholder('—');
```

### Copyable

```php
TextColumn::make('email')->copyable();  // adds copy-to-clipboard button
```

### Character Limit

```php
TextColumn::make('description')->limit(50);
```

## Summaries

Footer aggregates computed **server-side** for any column. Values travel in
the data response as plain JSON — no HTML, no client-side re-computation.

```php
use Panelume\Tables\Summarizers\Average;
use Panelume\Tables\Summarizers\Count;
use Panelume\Tables\Summarizers\Custom;
use Panelume\Tables\Summarizers\Range;
use Panelume\Tables\Summarizers\Sum;

TextColumn::make('amount')
    ->summarize(
        Count::make()->label('Rows'),
        Sum::make()->label('Total')->format('money:USD'),
        Average::make()->label('Ortalama'),
        Range::make()->label('Aralık'),
        Custom::make('Doubled', fn ($source, string $scope) => $source->sum('amount') * 2),
    );
```

- Built-ins: `Count`, `Sum`, `Average`, `Range` (min + max).
- `Custom` resolvers are server-only: the closure never serializes; the
  contract carries only `type: "custom"` plus the label.
- `format()` is a display hint (`number`, `money:USD`, `percent`); values in
  the payload are always raw numerics.

Scopes are requested with the `summary` query parameter on the data endpoint:

| Request | Aggregate over |
|---------|----------------|
| *(no param)* | nothing — the response has no `summaries` block at all |
| `?summary=page` | the rows on the current page (or cursor chunk) |
| `?summary=all` | the full filtered/searched/tenant-scoped set (one aggregate SQL query) |

Response shape (additive, `list` endpoint):

```json
{
  "data": [],
  "total": 42,
  "currentPage": 1,
  "perPage": 50,
  "summaries": {
    "amount": [
      { "type": "sum", "label": "Total", "format": "money:USD", "value": 12345.5 },
      { "type": "range", "label": "Aralık", "value": 12, "valueMax": 900 }
    ]
  }
}
```

## Column Groups

Group consecutive columns under a shared header:

```php
TextColumn::make('price')->columnGroup('Pricing'),
TextColumn::make('tax')->columnGroup('Pricing'),
```

Columns sharing a `columnGroup` label render under one spanning header when
they are adjacent in the current column order; ungrouped columns keep their
own header (rowspan). Reordering or hiding columns re-computes the runs.

## Row Grouping

Row grouping is a **presentation-level** concern: the schema carries a
`query.groupBy` hint, and groups are rendered from the page rows. No
`SQL GROUP BY` is applied to the data query (grouping plus pagination would
return the wrong rows).

```php
$table->columns([/* ... */])
    ->groupBy('status')   // default group shown in the UI
    ->groupsOnly();       // hide the "no grouping" view entirely
```

The UI renders collapsible group headers with a group-by selector; columns
that declare summaries get per-group aggregate chips in their group headers.
Summarizer values are computed over the group's rows on the current page.

## Filters

Available filter types:

| Filter | Description |
|--------|-------------|
| `SelectFilter` | Fixed option set with single or multi select |
| `BooleanFilter` | Boolean filter with optional tri-state UI |
| `TernaryFilter` | Explicit Yes / No / All state selector |
| `TrashedFilter` | Soft delete scope toggle (`active`, `trashed`, `all`) |
| `DateRangeFilter` | `from` / `to` date bounds |

```php
use Panelume\Tables\Filters\SelectFilter;
use Panelume\Tables\Filters\BooleanFilter;
use Panelume\Tables\Filters\DateRangeFilter;
use Panelume\Tables\Filters\TernaryFilter;
use Panelume\Tables\Filters\TrashedFilter;

$table->filters([
    SelectFilter::make('status')->options(['active' => 'Active', 'inactive' => 'Inactive']),
    BooleanFilter::make('is_verified'),
    TernaryFilter::make('published')->trueLabel('Yes')->falseLabel('No')->allLabel('All'),
    TrashedFilter::make('deleted_at'),
    DateRangeFilter::make('created_at')->fromLabel('From')->toLabel('To'),
]);
```

Filters are type-aware: booleans render yes/no toggles, ternary filters render Yes/No/All controls, trashed filters map to soft-delete scopes, and date range filters expose `from` / `to` inputs.

## Actions

### Row Actions

```php
use Panelume\Actions\Action;

$table->actions([
    Action::make('edit')->label('Edit'),
    Action::make('delete')->label('Delete')->danger()->requiresConfirmation(),
    Action::make('approve')->label('Approve')->optimistic(),
]);
```

### Bulk Actions

```php
$table->bulkActions([
    Action::make('delete-selected')->label('Delete Selected')->danger(),
    Action::make('export-selected')->label('Export Selected'),
]);
```

### Action Confirmation Modal

```php
Action::make('delete')
    ->danger()
    ->requiresConfirmation()
    ->modalHeading('Delete User')
    ->modalSubheading('This action cannot be undone.');
```

## Column Reorder

Users can drag-and-drop columns to reorder. Preference persists server-side:

```php
// Enabled by default — columns store width + order per user
// Clear preferences:
ColumnPreference::where('user_id', $userId)->delete();
```

## Column Width Persistence

Column widths can be set and persisted:

```php
TextColumn::make('name')->width(200);  // px or rem
```

Users can resize columns in the UI; widths persist per user via `ColumnPreferenceController`.

## Authorization

Three-tier authorization:

- **Visible + authorized** — shown, clickable
- **Visible + unauthorized + reason** — shown, disabled, tooltip with reason
- **Hidden** — not rendered

## Export

Tables support export with configurable parameters:

```php
$table->exportable()
    ->formats(['csv', 'xlsx', 'pdf'])
    ->fileName('users-export');
```

## CSV Import (Phase 11)

Opt-in per table. Rows are validated against the resource **form** rules and
created through the same write path as REST create (hooks, events, per-row
transactions), so a row that passes preview behaves identically to a
`POST /api/{resource}` create.

```php
$table->columns([/* ... */])->importable();
```

Endpoints (all authorize the resource `create` ability; 404 unless the table
is importable):

| Endpoint | Purpose |
|----------|---------|
| `POST /api/{resource}/import/preview` | Dry run: parses the CSV, validates every row, returns columns, suggested mapping, valid/total counts and per-row errors (capped by `fastpanel.import.max_errors`) |
| `POST /api/{resource}/import` | Stores the CSV, dispatches `ResourceImportJob`, returns `{success, message, jobId}` |
| `GET /api/{resource}/import/{job}/failed-rows` | Streamed CSV of the rows that failed, with their validation errors |

Request fields (multipart): `file` (csv, required), `mapping` (JSON object of
CSV header → resource field; an absent or empty value auto-maps by normalized
header name), `options` (JSON: `delimiter`, `max_errors`).

The queued job reports progress through the standard tracked-job surface
(`GET /api/jobs/{id}` + `job.progress` / `job.completed` / `job.failed` SSE
events). Rows that fail are written to a downloadable CSV whose URL lands in
the job's `output_url`. The Lit wizard (`fp-import-dialog`, opened from the
table toolbar when the schema declares `import.enabled`) walks the user
through upload → mapping → preview → progress → failed-rows download.

Config (`config/fastpanel.php`): `import.disk`, `import.max_size_kb`,
`import.max_errors`.

### CSV limits

The default upload ceiling is 10 MiB (`import.max_size_kb = 10240`). Each file
can contain up to 10,000 data rows, 256 columns per record, and 64 KiB per
logical record, including its line endings. Quoted multiline fields count as
one record. Empty data records are skipped. Preview returns up to five sample
rows and reports at most the configured `import.max_errors` validation errors.
Preview and start reject files outside these limits before queueing a write.

The web request reads the upload as a stream. The worker uses temporary disk
space for a verified copy of the source and the failed-row report. Provide
temporary disk space for both files for each concurrent worker. The report
preserves the original column names, values from mapped columns, and the
1-based logical data row number.

The 10 MiB regression fixture exercises preview and a synchronous import of
invalid rows with a failed-row report larger than the source. PHP 8.4 on
Windows with SQLite used 15.8 MiB and 8.8 MiB of extra peak PHP memory,
respectively. The regression allows up to 20 MiB of extra peak memory.

### Recover an interrupted import

Run the import journal migration before starting upgraded workers. The
`fastpanel_import_rows` table must exist on the resource model's database
connection. Run the migration on each additional connection used by imports.
Drain older import jobs before upgrading. An old interrupted job has no
reliable checkpoint and requires manual reconciliation of existing records.

Use a durable asynchronous queue with Laravel failed-job storage to support
recovery. For an import queued after the upgrade:

1. Keep its original upload on the configured import disk and preserve the
   Laravel failed-job entry. Resolve the worker, database, or storage error.
   If the worker exited abruptly, allow the queue's reservation or visibility
   timeout to expire and let the worker record the failed delivery.
2. Run `php artisan queue:failed`. Locate the `ResourceImportJob` whose display
   name includes the import ID shown in Panelume. Run
   `php artisan queue:retry <failed-job-uuid>` using the queue UUID listed by
   Laravel.
3. Confirm the same import ID reaches `completed`. Review its counts and
   download the failed-row CSV for validation errors. Submit corrected
   validation failures as a separate import.

The retry verifies the original source bytes and reuses committed row outcomes.
A resource row and its checkpoint commit together on a transactional database.
An unexpected exception stops processing so the outstanding row can be
attempted again. The original
resource connection and tenant context must be available on retry. Resource
hooks with external side effects should defer them until commit or make them
idempotent. Keep journal entries for as long as the queue job may be retried.

### Update / upsert modes (Phase 16)

```php
$table->importable(['create', 'update', 'upsert'])
    ->importUniqueColumns('email'); // composite: ['org_id', 'sku']
```

Pass `options.mode` on start (`create` | `update` | `upsert`). Unique columns are
read from the resource declaration (not from the client). `update` fails a row
when no match exists; `upsert` creates it. Job summary reports created/updated/failed.

## Execution Modes

| Mode | Behavior |
|------|----------|
| `optimistic()` | Instant UI feedback, reverts on error |
| `pessimistic()` | Waits for server response (default) |

## Job Progress

Long-running actions use job status polling:

```php
$result = ActionResult::queued($jobId, 'Job started.');
```

Frontend polls `GET /admin/api/jobs/{id}` for progress.
