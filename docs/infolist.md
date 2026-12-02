# Infolist

Read-only detail view for displaying a single record.

## Basic Usage

```php
use Panelume\Infolists\Infolist;
use Panelume\Infolists\Entries\TextEntry;
use Panelume\Infolists\Entries\IconEntry;

public function infolist(Infolist $infolist): Infolist
{
    return $infolist->schema([
        TextEntry::make('name')->label('Full Name'),
        TextEntry::make('email'),
        IconEntry::make('is_active')->boolean(),
    ])->columns(2);
}
```

## Entry Types

| Entry | Description |
|-------|-------------|
| `TextEntry` | Text with label, description, tooltip |
| `IconEntry` | Boolean or status icon |
| `ImageEntry` | Image thumbnail |
| `UrlEntry` | Clickable link |
| `EmailEntry` | mailto: link |
| `BooleanEntry` | Yes/No or icon/switch display |
| `ColorEntry` | Color swatch |
| `SeparatorEntry` | Visual divider |
| `HtmlEntry` | Raw HTML rendering |

## Grid Layout

```php
$infolist->columns(3); // 3-column grid
```

## Column Span

```php
TextEntry::make('description')->columnSpan(2); // spans 2 columns
```

## Entry Ordering

```php
TextEntry::make('name')->order(1);
TextEntry::make('email')->order(2);
```
