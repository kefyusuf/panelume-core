# Theme Editor

Visual theme editor for Panelume panels — modify colors, fonts, and spacing without writing CSS.

## Architecture

- **Theme model** — stores JSON config in `fastpanel_themes` table
- **ThemeService** — generates CSS custom properties from config
- **ThemeMiddleware** — injects active theme CSS variables into Blade layout
- **`<fp-theme-editor>`** — Lit component with color pickers, font select, spacing controls, preview, and export/import

## Theme Config

```php
use Panelume\Theme\Theme;

$theme = Theme::create([
    'name' => 'Dark Mode',
    'is_active' => true,
    'config' => [
        'colors' => [
            'primary' => '#6366f1',
            'sidebar' => '#1e293b',
            'background' => '#0f172a',
            'text' => '#f8fafc',
        ],
        'fonts' => [
            'heading' => 'Inter',
            'body' => 'Inter',
        ],
        'spacing' => [
            'sidebar' => '16rem',
            'gutter' => '1.5rem',
        ],
    ],
]);
```

## CSS Variables

All theme values map to `--fp-*` CSS custom properties:

| Variable | Source |
|----------|--------|
| `--fp-primary` | `colors.primary` |
| `--fp-sidebar-bg` | `colors.sidebar` |
| `--fp-bg` | `colors.background` |
| `--fp-text` | `colors.text` |
| `--fp-font-heading` | `fonts.heading` |
| `--fp-font-body` | `fonts.body` |
| `--fp-sidebar-width` | `spacing.sidebar` |
| `--fp-gutter` | `spacing.gutter` |

## API

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/admin/api/themes` | List all themes |
| POST | `/admin/api/themes` | Create theme |
| GET | `/admin/api/themes/{id}` | Get theme |
| PUT | `/admin/api/themes/{id}` | Update theme |
| DELETE | `/admin/api/themes/{id}` | Delete theme |
| POST | `/admin/api/themes/{id}/apply` | Activate theme |
| GET | `/admin/api/themes/{id}/export` | Export theme JSON |
| POST | `/admin/api/themes/import` | Import theme JSON |

## Per-User Themes

Themes can be assigned to individual users via the `user_id` column. When `user_id` is `null`, the theme is global (available to all users). When set, the theme is scoped to that specific user.

Resolution order (via `ThemeService::activeFor($user)`):
1. Active theme with matching `user_id`
2. Active global theme (`user_id IS NULL`)
3. `null` if no active theme exists

This allows users to have their own theme preferences while falling back to a global default. The `apply` and `deactivateOthers` methods do not scope by user — they operate globally. For per-user scoping, use `activeFor()` to resolve the correct theme.

## Frontend

```html
<fp-theme-editor
  theme-id="1"
  api-base="/admin/api"
  config='{"colors":{"primary":"#6366f1"}}'>
</fp-theme-editor>
```

## Styling panel components from the host application

Set Panelume's `--fp-*` CSS properties on the panel or an individual
component. Use `::part()` for exposed elements and slots for your own content.
This works from the host stylesheet compiled by Vite or Tailwind.

```css
fp-form-renderer {
    --fp-field-padding: 0.75rem;
}

fp-form-renderer::part(label) {
    font-weight: 600;
}

fp-data-table::part(header-cell) {
    border-block-end-width: 2px;
}
```

| Component | Parts | Named slots |
| --- | --- | --- |
| `fp-app-shell` | `brand`, `sidebar`, `navigation`, `navigation-link`, `topbar`, `title`, `search-input`, `topbar-actions`, `content` | `brand`, `topbar-actions`; default content |
| `fp-form-renderer` | `form`, `field`, `label`, `input`, `select`, `hint`, `error`, `section`, `section-heading`, `fieldset`, `tab-list`, `tab`, `tab-panel` | `before-fields`, `after-fields` |
| `fp-data-table` | `toolbar`, `search`, `create`, `head`, `body`, `header-cell`, `row`, `cell`, `pagination`, `dialog`, `dialog-body`, `dialog-actions` and shared form parts | `toolbar-actions` |
| `fp-modal` | `dialog`, `header`, `title`, `body`, `footer`, `close`, `cancel` | `heading`, `actions`; default body |
| `fp-dashboard` | `toolbar`, `filters`, `grid`, `widget`, `widget-header`, `widget-title`, `widget-body`, `chart-bar`, `chart-legend` | `toolbar-actions` |
| `fp-infolist` | `entry`, `entry-label`, `entry-value`, `entry-description`, `badge`, `image`, `link`, `separator` | — |
| `fp-wizard-renderer` | `steps`, `step`, `progress`, `content`, `actions`, `error` | — |
| `fp-notification-center` | `toggle`, `badge`, `panel`, `list`, `item`, `item-title`, `item-body`, `toast-title`, `toast-message`, `toast-dismiss` | default |
| `fp-toast` | `header`, `title`, `message`, `dismiss` | — |

Light and dark status surfaces use the semantic tokens from the bundled
stylesheet, such as `--fp-error-bg`, `--fp-error-border`, and
`--fp-error-text`. Dynamic values such as chart proportions and resized
column widths use component-specific CSS variables.
