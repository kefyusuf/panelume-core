# Schema Caching

Panelume uses a two-phase schema compilation strategy to minimize response times and server load.

## Architecture

```
Schema Compiler
  ├── compileBase()           → cache structural table schema per tenant
  └── decorateTableForUser()  → apply plugin hooks and user permissions on every request
```

**Phase 1 — Base Schema:** The table structure is cached with `rememberForever`. The key includes the v1 namespace, resource slug, active tenant ID when present, and the plugin signature. Resource declarations for columns, filters, and actions are structural.

**Phase 2 — User Decoration:** Schema and action plugin hooks run on every request after retrieving the base schema. The response includes actor-specific action authorization and `userCan` permissions.

## HTTP Caching

Schema endpoints include HTTP-level caching via the `CacheSchema` middleware:

| Header | Value | Purpose |
|--------|-------|---------|
| `ETag` | MD5 hash of response body | Enables conditional requests |
| `Cache-Control` | `private, max-age=0, must-revalidate` | Forces revalidation |
| `304 Not Modified` | Returned when ETag matches | Empty body, no recompilation |

## Cache Invalidation

Clear cached schemas:

```bash
php artisan panelume:cache:clear --schema
```

The command supports tag-based invalidation when using Redis or Memcached:

```bash
php artisan panelume:cache:clear --all
```

When using the file or database cache driver, run:

```bash
php artisan cache:clear
```

## Enabled Endpoints

Schema caching is enabled on these routes:

- `GET /admin/schema/{resource}/table`
- `GET /admin/schema/{resource}`
- `GET /admin/schema/{resource}/form`
- `GET /admin/schema/{resource}/infolist`

## Performance

Schema caching reduces response time by eliminating per-request recompilation:

| Scenario | Without Cache | With Cache |
|----------|--------------|------------|
| First request | Full compilation | Full compilation (once) |
| Subsequent requests | Full compilation | Lightweight decoration (ETag validation) |
| Browser refresh | Full response | 304 Not Modified (empty body) |

## Discovery manifest

After adding or removing resource files, page classes, or Composer plugins, run:

```bash
php artisan panelume:cache
php artisan route:cache
```

The discovery manifest stores discovered class names and parsed YAML definitions in `bootstrap/cache/fastpanel.php`. Application-configured resources and pages still use the current configuration. Rebuild the manifest as part of a deployment that changes discovered files. `panelume:cache:clear` removes the manifest and the compiled schema cache. `panelume:cache:clear --schema` keeps the manifest.

With Laravel route caching enabled, Panelume primes its registries during boot and validates each matched managed route before its handler runs.
