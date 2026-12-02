# Panelume JSON Schema v1

Panelume schema payloads are versioned as a portable contract.

> **Semver promise (effective v1.0.0):** Breaking changes to the schema shape documented on this page require a new major version (v2). Additive, backward-compatible fields may be introduced within v1. The published JSON Schema files close `additionalProperties` on relation sub-objects in `resource.json` to prevent third-party drift. Field, column, and filter definitions retain `additionalProperties: true` because their types emit type-specific extensions.
>
> **v0 backward compatibility:** Clients sending `X-FastPanel-Schema-Version: 0` receive the v0.1.0 schema version string in the response body. This compatibility layer exists to ease migration.

## Version negotiation

| Request header `X-FastPanel-Schema-Version` | Behavior |
| --- | --- |
| Missing or empty | Defaults to current v1 (`v1.0.0`). |
| `1` | Resolves to `v1.0.0`. |
| `0` | Resolves to `v0.1.0` (compatibility). |
| Any other value | **Rejected with HTTP 400.** No silent fallback to current. |

Response headers echo the **resolved** contract id (for example `X-FastPanel-Schema-Version: v1.0.0`), not the raw request header. The response body `schemaVersion` always uses the resolved semantic version string (`v1.0.0` / `v0.1.0`).

Every schema HTTP response includes:

```http
X-FastPanel-Schema-Version: v1.0.0
```

## Canonical source and drift gate

PHP runtime compilation is the **primary** contract source (decision C). Published JSON Schema files under `schema/v1/` and shared fixtures under `contracts/fixtures/v1/` are derived artifacts.

Regenerate table/resource fixtures from the runtime:

```bash
php artisan panelume:schema-export --path=contracts/fixtures/v1
```

Re-running the export with no code change must produce an empty `git diff` (CI drift gate).

The canonical machine-readable schemas live under `schema/v1/`:

- `schema/v1/resource.json`
- `schema/v1/table.json`
- `schema/v1/form.json`
- `schema/v1/infolist.json`
- `schema/v1/action.json`
- `schema/v1/filter.json`
- `schema/v1/dashboard.json`
- `schema/v1/theme.json`

## Additive v1 fields (Phase 2/3)

These fields are **additive within v1** and do not require a major bump:

| Location | Field | Type | Notes |
| --- | --- | --- | --- |
| Table payload | `states` | `object\|omitted` | Static state machine block from `TransitionCompiler`. Omitted when there are no transitions. |
| Action | `hostOwned` | `boolean` | `true` when the handler owns authorization for this action. |
| Action | `authorization` | `string` | `framework` or `handler-owned`. Labels the authorization seam; not an escape hatch. |
| Action (compiled) | `transition` | `object\|null` | `{ field, from, to }` when the action is a declared state transition. |

## Action prepare (GET)

Zero-side-effect prepare metadata:

```http
GET /admin/api/{resource}/{id}/actions/{action}
```

Returns action schema plus optional `state` transition. Never invokes `Action::handle()`, never writes notifications, never persists.

Unknown action → 404. Unauthorized → `application/problem+json` 403.

## Problem documents

HTTP failures use `application/problem+json` with a stable machine-readable `code`:

| Status | Code | Meaning |
| --- | --- | --- |
| 401 | `FP_AUTHENTICATION_REQUIRED` | Authentication required. |
| 403 | `FP_PANEL_ACCESS_DENIED` / `FP_OPERATION_FORBIDDEN` | Panel or operation forbidden. |
| 409 | `FP_STATE_CONFLICT` | Record changed state before the operation applied. |
| 422 | `FP_VALIDATION_FAILED` | Validation failed. |

Unknown problem codes must take the generic fail-closed UI path. SDK consumers keep the raw body beside typed fields.

## Unknown renderer capabilities (D-E)

- Unknown capability keys fall back to a defined default with a visible warning.
- Unknown problem codes never branch into specialized copy; they use the generic fail-closed path.
- Private server context, callbacks, and persistence hooks never appear in the portable contract.

## Resource schema

Reference schema: `schema/v1/resource.json`

| Field | Type | Notes |
| --- | --- | --- |
| `schemaVersion` | `string` | Current package-emitted schema version string. |
| `resource.slug` | `string` | Resource slug used in routes and API paths. |
| `resource.label` | `string` | Display label used in navigation/UI. |
| `endpoints.schema` | `string` | Resource schema endpoint. |
| `endpoints.table` | `string` | Table schema endpoint. |
| `endpoints.data` | `string` | Data endpoint for records. |
| `relations` | `array<object>` | Optional relation manager metadata emitted by resources implementing `HasRelationManagers`. |
| `userCan.viewAny` | `boolean` | Present when an authenticated user exposes `hasPermissionTo()`. |
| `userCan.view` | `boolean` | Same as above. |
| `userCan.create` | `boolean` | Same as above. |
| `userCan.update` | `boolean` | Same as above. |
| `userCan.delete` | `boolean` | Same as above. |

```json
{
  "schemaVersion": "v1.0.0",
  "resource": {
    "slug": "users",
    "label": "Users"
  },
  "endpoints": {
    "schema": "/admin/schema/users",
    "table": "/admin/schema/users/table",
    "data": "/admin/api/users"
  },
  "relations": [
    {
      "slug": "posts",
      "label": "Posts",
      "schema": {
        "table": {
          "columns": []
        },
        "form": {
          "fields": []
        },
        "actions": []
      }
    }
  ]
}
```

## Table schema

Reference schema: `schema/v1/table.json`

| Field | Type | Notes |
| --- | --- | --- |
| `schemaVersion` | `string` | Current package-emitted schema version string. |
| `resource` | `string` | Resource slug. |
| `columns` | `array<object>` | Table column definitions from `Table::toSchema()`. Core types currently include `text`, `date`, `boolean`, `image`, `belongs_to`, `has_many`, `count`, `badge`, and `icon`. |
| `filters` | `array<object>` | Filter definitions from `Table::toSchema()`. Core types currently include `select`, `boolean`, `ternary`, `trashed`, and `date_range`. |
| `actions` | `array<object>` | Row or bulk actions from `Table::toSchema()`. |
| `relations` | `array<object>` | Derived relation metadata from relation-aware columns. |
| `states` | `object` | Optional static state machine (`TransitionCompiler`). Present only when the resource declares transitions. |
| `query.defaultSort` | `string|null` | Default sort column. |
| `query.pagination` | `string` | Pagination mode, currently `page` or `cursor`. |
| `query.perPageOptions` | `array<int>` | Allowed page sizes. |
| `query.stickyHeader` | `boolean` | Sticky header toggle. |
| `query.expandableRelation` | `string|null` | Expandable relation name. |
| `query.groupBy` | `string|null` | Grouping column. |
| `query.emptyMessage` | `string|null` | Empty-state title. |
| `query.emptyDescription` | `string|null` | Empty-state description. |

```json
{
  "schemaVersion": "v1.0.0",
  "resource": "users",
  "columns": [
    {
      "name": "name",
      "type": "text",
      "label": "Name",
      "sortable": true,
      "searchable": true
    },
    {
      "name": "status",
      "type": "badge",
      "label": "Status",
      "colors": {
        "draft": "gray",
        "published": "success"
      },
      "defaultColor": "gray"
    }
  ],
  "filters": [
    {
      "name": "published",
      "type": "ternary",
      "label": "Published",
      "trueLabel": "Yes",
      "falseLabel": "No",
      "allLabel": "All"
    }
  ],
  "actions": [
    {
      "name": "edit",
      "label": "Edit",
      "executionMode": "pessimistic",
      "visible": true
    }
  ],
  "relations": [],
  "query": {
    "defaultSort": null,
    "pagination": "page",
    "perPageOptions": [10, 25, 50, 100],
    "stickyHeader": false,
    "expandableRelation": null,
    "groupBy": null,
    "emptyMessage": null,
    "emptyDescription": null
  }
}
```

## Form schema

Reference schema: `schema/v1/form.json`

| Field | Type | Notes |
| --- | --- | --- |
| `schemaVersion` | `string` | Current package-emitted schema version string. |
| `resource` | `string` | Resource slug. |
| `fields` | `array<object>` | Regular form field definitions. |
| `columns` | `integer` | Optional form grid width. |
| `type` | `string` | Present for wizard forms and currently equals `wizard`. |
| `steps` | `array<object>` | Wizard step definitions with nested `fields`. |

```json
{
  "schemaVersion": "v1.0.0",
  "resource": "users",
  "fields": [
    {
      "name": "email",
      "type": "text",
      "label": "Email",
      "required": true,
      "disabled": false,
      "readonly": false
    }
  ]
}
```

## Infolist schema

Reference schema: `schema/v1/infolist.json`

| Field | Type | Notes |
| --- | --- | --- |
| `schemaVersion` | `string` | Current package-emitted schema version string. |
| `resource` | `string` | Resource slug. |
| `endpoints.data` | `string` | Record data endpoint used by the infolist. |
| `entries` | `array<object>` | Infolist entries emitted by `Infolist::toSchema()`. |
| `gridColumns` | `integer|null` | Grid column count. |

```json
{
  "schemaVersion": "v1.0.0",
  "resource": "users",
  "endpoints": {
    "data": "/admin/api/users"
  },
  "entries": [
    {
      "name": "name",
      "type": "text",
      "label": "Full Name"
    }
  ],
  "gridColumns": 2
}
```

## Action schema

Reference schema: `schema/v1/action.json`

| Field | Type | Notes |
| --- | --- | --- |
| `name` | `string` | Action identifier. |
| `label` | `string` | UI label. |
| `danger` | `boolean` | Marks a destructive action. |
| `requiresConfirmation` | `boolean` | Whether the UI should confirm execution. |
| `executionMode` | `string` | `optimistic` or `pessimistic`. |
| `modalForm` | `string|null` | Named modal form preset. |
| `bulk` | `boolean` | Whether the action is bulk-capable. |
| `icon` | `string|null` | Optional icon name. |
| `authorized` | `boolean` | Authorization result as emitted by the server. |
| `reason` | `string|null` | Optional authorization or visibility reason. |
| `visible` | `boolean` | Current visibility decision. |
| `hostOwned` | `boolean` | Optional. `true` when the handler owns authorization for this action. |
| `authorization` | `string` | Optional. `framework` or `handler-owned`. |

```json
{
  "name": "delete",
  "label": "Delete",
  "danger": true,
  "requiresConfirmation": true,
  "executionMode": "pessimistic",
  "modalForm": null,
  "bulk": false,
  "icon": null,
  "authorized": true,
  "reason": null,
  "visible": true,
  "hostOwned": false,
  "authorization": "framework"
}
```

## Filter schema

Reference schema: `schema/v1/filter.json`

| Field | Type | Notes |
| --- | --- | --- |
| `name` | `string` | Filter identifier. |
| `type` | `string` | Current core types are `select`, `boolean`, `ternary`, `trashed`, and `date_range`. |
| `label` | `string` | UI label. |
| `visible` | `boolean` | Visibility flag. |
| `default` | `mixed` | Default filter state. |
| `operator` | `string` | Query operator. |
| `options` | `object` | Select filter options. |
| `multiple` | `boolean` | Multi-select support. |
| `placeholder` | `string|null` | Select placeholder. |
| `searchable` | `boolean` | Select search toggle. |
| `trueLabel` | `string|null` | Boolean filter true label. |
| `falseLabel` | `string|null` | Boolean filter false label. |
| `triState` | `boolean` | Boolean filter tri-state toggle. |
| `allLabel` | `string|null` | Shared all-state label for ternary and trashed filters. |
| `activeLabel` | `string|null` | Trashed filter active-record label. |
| `trashedLabel` | `string|null` | Trashed filter trashed-record label. |
| `fromLabel` | `string|null` | Date range filter lower bound label. |
| `toLabel` | `string|null` | Date range filter upper bound label. |

```json
{
  "name": "created_at",
  "type": "date_range",
  "label": "Created",
  "visible": true,
  "default": null,
  "operator": "=",
  "fromLabel": "From",
  "toLabel": "To"
}
```

## Dashboard schema

Reference schema: `schema/v1/dashboard.json`

| Field | Type | Notes |
| --- | --- | --- |
| `widgets` | `array<object>` | Dashboard widget payloads returned by `DashboardManager::render()`. |
| `widgets[].type` | `string` | `stat`, `chart`, `recent_actions`, or `recent_records`. |
| `widgets[].id` | `string` | Stable widget identifier. |
| `widgets[].label` | `string` | Widget label. |
| `widgets[].width` | `integer` | Grid width unit. |
| `widgets[].height` | `integer` | Grid height unit. |

```json
{
  "widgets": [
    {
      "type": "stat",
      "id": "total_users",
      "label": "Total Users",
      "value": 42,
      "icon": "users",
      "trend": "+12%",
      "width": 1,
      "height": 1
    }
  ]
}
```

## Theme schema

Reference schema: `schema/v1/theme.json`

| Field | Type | Notes |
| --- | --- | --- |
| `id` | `integer` | Theme primary key. |
| `name` | `string` | Theme name. |
| `is_active` | `boolean` | Active theme flag. |
| `is_dark` | `boolean` | Dark-mode preset flag. |
| `config` | `object` | Theme configuration payload. |
| `created_at` | `string|null` | Eloquent timestamp. |
| `updated_at` | `string|null` | Eloquent timestamp. |

```json
{
  "id": 1,
  "name": "My Theme",
  "is_active": true,
  "is_dark": false,
  "config": {
    "colors": {
      "primary": "#3b82f6"
    }
  },
  "created_at": "2026-06-05T10:00:00.000000Z",
  "updated_at": "2026-06-05T10:00:00.000000Z"
}
```
