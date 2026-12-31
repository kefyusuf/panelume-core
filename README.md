# Panelume Core

Panelume Core provides Laravel resources, versioned JSON schemas, REST endpoints, and the bundled Web Components panel. Laravel handles routing, policies, validation, Eloquent, configuration, and queues.

## Requirements

- PHP 8.3 or newer and Laravel 12 or 13.
- Composer 2.
- A database supported by Laravel migrations. The Packagist package includes built browser assets.

See [Compatibility](docs/compatibility.md) for the tested matrix and optional integrations.

## Installation

```bash
composer require panelume/panelume:2.0.12
php artisan panelume:install
```

Follow the [installation guide](docs/installation.md) to grant panel access and sign in. For a new application, see [Panelume Starter](https://github.com/kefyusuf/panelume-starter).

## Resources and headless API

Use PHP resources to define forms, tables, actions, relationships, dashboards, and state transitions. A bundled panel can render these definitions, and a headless client can consume the same API. See the [API reference](docs/api.md) and [resource guide](docs/resources.md).

Calendar and Page Builder are archived. The Filament importer is experimental.

## Documentation

See the `docs/` directory for package guides:

- `docs/installation.md` — Install & configure
- `docs/resources.md` — Resource definitions
- `docs/tables.md` — Tables, columns, filters
- `docs/forms.md` — Forms, fields, validation
- `docs/infolist.md` — Read-only detail views
- `docs/dashboard.md` — Dashboard & widgets
- `docs/actions.md` — Actions, jobs, authorization
- `docs/relationships.md` — Relationship endpoints
- `docs/multi-panel.md` — Multi-panel setup
- `docs/theme-editor.md` — Visual theme editor
- `docs/audit-log.md` — Activity tracking
- `docs/ai.md` — AI content enhancement
- `docs/compatibility.md` — Version compatibility
- `docs/sse-deployment.md` — SSE deployment notes

## Support

Open a [public issue](https://github.com/kefyusuf/panelume-core/issues/new) for Core installation questions and bug reports. Report vulnerabilities through [GitHub private vulnerability reporting](https://github.com/kefyusuf/panelume-core/security/advisories/new).

## License

MIT
