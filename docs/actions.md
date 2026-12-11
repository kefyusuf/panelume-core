# Actions

Actions let you run custom logic on one or many records.

## Row Actions

Row actions appear per-record in the table.

```php
use Panelume\Actions\Action;

Action::make('approve')
    ->label('Approve')
    ->icon('check')
    ->optimistic(),

Action::make('archive')
    ->label('Archive')
    ->danger()
    ->requiresConfirmation(),

Action::make('send-invoice')
    ->label('Send Invoice')
    ->icon('mail'),
```

Display actions with the table:

```php
public function table(Table $table): Table
{
    return $table->columns([...])
        ->actions([
            Action::make('view')->label('View'),
            Action::make('edit')->label('Edit'),
            Action::make('delete')->label('Delete')->danger()->requiresConfirmation(),
        ]);
}
```

## Bulk Actions

Bulk actions run across selected rows.

```php
Action::make('bulk-approve')
    ->label('Approve Selected')
    ->bulk(),

Action::make('bulk-delete')
    ->label('Delete Selected')
    ->bulk()
    ->danger()
    ->requiresConfirmation(),
```

Register with the table:

```php
public function table(Table $table): Table
{
    return $table->columns([...])
        ->actions([...])
        ->bulkActions([
            Action::make('export-selected')->label('Export Selected')->bulk(),
            Action::make('delete-selected')->label('Delete Selected')->bulk()->danger(),
        ]);
}
```

## Action Confirmation

Actions that modify data should request confirmation before executing.

```php
Action::make('delete')
    ->danger()
    ->requiresConfirmation()  // Shows a modal before executing

Action::make('archive')
    ->danger()
    ->requiresConfirmation()
    ->confirm('Move this record to archive? It will not be visible to users.')  // Custom message
```

When `requiresConfirmation()` is set, the user sees a modal with action label and confirmation text before the action runs. Dangerous actions (`->danger()`) show a "This action cannot be undone" warning.

Bulk actions also respect confirmation:

```php
Action::make('bulk-delete')
    ->label('Delete Selected')
    ->bulk()
    ->danger()
    ->requiresConfirmation()
    ->confirm('Permanently delete the selected records?'),
```

## Execution Modes

| Mode | Behavior | Use Case |
|------|----------|----------|
| `optimistic()` | Instant UI feedback, reverts on error | Quick toggles (approve, publish, flag) |
| `pessimistic()` | Waits for server response (default) | Mutations with side effects (send email, charge) |

## Action Handlers

Handle actions in your resource using naming conventions:

```php
class OrderResource extends Resource
{
    // Row action handler: {actionName}Action
    public function approveAction($record, array $data): ActionResult
    {
        $record->update(['status' => 'approved']);

        return ActionResult::success('Order approved.');
    }

    // Bulk action handler: bulk{ActionName}Action
    public function bulkApproveAction(array $ids, array $data): ActionResult
    {
        Order::whereIn('id', $ids)->update(['status' => 'approved']);

        return ActionResult::success(count($ids) . ' orders approved.');
    }
}
```

## Modal Forms

Add a form to collect input before executing an action:

```php
Action::make('reject')
    ->label('Reject')
    ->danger()
    ->requiresConfirmation()
    ->modalForm('reject-form'),
```

Define the form in your resource:

```php
public function rejectForm(): Form
{
    return Form::make()->schema([
        TextareaInput::make('reason')->required()->label('Rejection reason'),
    ]);
}
```

Access form data in the handler:

```php
public function rejectAction($record, array $data): ActionResult
{
    $record->update([
        'status' => 'rejected',
        'rejection_reason' => $data['reason'],
    ]);

    return ActionResult::success('Order rejected.');
}
```

## Authorization

Control who can run an action:

```php
Action::make('approve')
    ->authorize($user->can('approve_orders')),

Action::make('delete')
    ->authorize(false, 'Only admins can delete.')
    ->danger(),
```

## Long-Running Actions

For actions that take longer than a request timeout, use job-queued actions:

```php
public function exportAction($record, array $data): ActionResult
{
    $jobId = Str::uuid()->toString();
    ExportJob::dispatch($record, $jobId);

    return ActionResult::queued($jobId, 'Export started.');
}
```

The frontend polls `GET /admin/api/jobs/{jobId}` for progress. The job class should update progress via event or cache:

```php
class ExportJob implements ShouldQueue
{
    use TrackedJob;

    public function handle(): void
    {
        $this->setProgress(0, 'Starting export...');
        // ... processing ...
        $this->setProgress(50, 'Halfway there...');
        // ... finish ...
        $this->setProgress(100, 'Export complete.');
    }
}
```

## Return Values

| Method | Description |
|--------|-------------|
| `ActionResult::success(string $message)` | Action completed successfully |
| `ActionResult::error(string $message)` | Action failed |
| `ActionResult::warning(string $message)` | Action completed with warnings |
| `ActionResult::queued(string $jobId, string $message)` | Action queued for background processing |

## Real-World Example

```php
class InvoiceResource extends Resource
{
    public function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('number')->searchable(),
            TextColumn::make('total')->money('USD'),
            BadgeColumn::make('status')
                ->colors(['paid' => 'success', 'overdue' => 'danger', 'pending' => 'warning']),
            DateColumn::make('due_at'),
        ])->actions([
            Action::make('send-reminder')->label('Send Reminder')->icon('mail'),
            Action::make('mark-paid')->label('Mark Paid')->optimistic()->authorize($user->can('update_invoices')),
            Action::make('void')->label('Void')->danger()->requiresConfirmation()->modalForm('void-form'),
        ])->bulkActions([
            Action::make('bulk-send-reminders')->label('Send Reminders')->bulk(),
        ]);
    }

    public function sendReminderAction($record, array $data): ActionResult
    {
        $record->notify(new InvoiceReminderNotification($record));

        return ActionResult::success('Reminder sent to ' . $record->customer->email);
    }

    public function markPaidAction($record, array $data): ActionResult
    {
        $record->update(['status' => 'paid', 'paid_at' => now()]);

        return ActionResult::success('Invoice marked as paid.');
    }

    public function voidForm(): Form
    {
        return Form::make()->schema([
            TextareaInput::make('reason')->required(),
        ]);
    }

    public function voidAction($record, array $data): ActionResult
    {
        $record->update(['status' => 'voided', 'void_reason' => $data['reason']]);

        return ActionResult::success('Invoice voided.');
    }

    public function bulkSendRemindersAction(array $ids, array $data): ActionResult
    {
        Invoice::whereIn('id', $ids)->get()->each->notify(new InvoiceReminderNotification);

        return ActionResult::success('Reminders sent to ' . count($ids) . ' invoices.');
    }
}
```

## Inline action handlers

Register a Closure on the same action builder used for class-based handlers.

```php
use Panelume\Actions\Action;
use Panelume\Actions\Results\ActionResult;

Action::make('publish')
    ->label('Publish')
    ->requiresConfirmation()
    ->action(static function (Post $record, array $data): ActionResult {
        $record->update(['status' => 'published']);

        return ActionResult::success('Post published.');
    });
```

The handler runs server-side with the resolved record and action data after
the regular authorization and validation pipeline. Schema consumers receive
the action metadata.
