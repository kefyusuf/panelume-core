# Compatibility

Panelume actively verifies Laravel 12.x and 13.x with PHP 8.3 and 8.4.

The package runtime is Laravel-native and does not require Livewire. The browser runtime is shipped as published Web Components from `resources/dist` to `public/vendor/fastpanel`.

## Required Runtime

- PHP 8.3+
- Laravel 12.x or 13.x
- A database supported by Laravel migrations
- Published Panelume assets via `php artisan panelume:install`

## Laravel 11 upgrades

The package retains Laravel 11 in its Composer constraints for existing integrations. Laravel 11 reached upstream end of security support on March 12, 2026. Composer advisory blocking prevents a fresh Laravel 11 test install, and the active CI matrix covers Laravel 12 and 13. Upgrade existing installations to a maintained Laravel release with Composer's advisory protection enabled. See the [Laravel support policy](https://laravel.com/docs/releases#support-policy) and the [Laravel 12 upgrade guide](https://laravel.com/docs/12.x/upgrade).

## Optional Integrations

Panelume detects optional integrations only when their classes are installed and available:

- Spatie Permission for role and permission workflows
- Spatie Media Library for richer media handling
- Stancl Tenancy for tenant-aware behavior
- DomPDF, PHPWord, and PhpSpreadsheet for export formats

The Calendar and Page Builder preview packages are archived. The active sibling packages are Media, Tags, Translatable, Two-Factor Authentication, and Impersonation. The standalone Permissions sibling is deprecated.

## Tenant-aware resources

With Stancl Tenancy installed, tenant-aware resource queries use the active tenant key and the resource model's `tenant_id` column by default. Set `fastpanel.tenancy.foreign_key` to the foreign-key column used by your models when it differs. Queries for tenant-aware resources require an active tenant in this integration.

## Permission Layering

Use Core's built-in permission management plugin with Spatie Permission. For an existing installation of the deprecated `panelume/permissions` package, remove the standalone package to activate the built-in plugin.

Both plugins require the application's `manageFastPanelPermissions` Gate for the management page, reads, and mutations. Define the ability for the intended administrators before using the management UI.

## Input and output handling

- Offset and cursor table pagination cap each page at 100 by default. Configure `fastpanel.pagination.max_per_page` to change the cap. Global search accepts a limit from 1 to 50 per resource.
- Panelume treats potentially formula-like text in synchronous and queued CSV export cells as spreadsheet text.
- Panelume sanitizes RichEditor values in its resource write operations. The sanitizer retains safe formatting, HTTP(S) and mail links, and relative paths.
- Audit payloads recursively omit keys containing `password`, `secret`, or `token`. Customize the case-insensitive fragments in `fastpanel.audit.sensitive_key_fragments`.

## Record keys and cursor pagination

Resource CRUD and the nested resource API accept UUIDs, ULIDs, and conventional string or integer primary keys. Bulk delete uses each model's primary key and runs the same deletion lifecycle as a single-record delete.

Cursor pagination uses the model key to break sort ties. Treat cursor values as opaque and keep the sort unchanged while traversing a result set. Inline updates accept an optional `expected_version` from the resource version field and respond with HTTP 409 when the version has changed.
