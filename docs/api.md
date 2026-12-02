# API Reference

All endpoints are prefixed with the panel prefix (default: `/admin`). Responses are JSON.

## Schema Endpoints

| Method | Path | Description |
|--------|------|-------------|
| `GET` | `/schema/{resource}` | Full resource schema |
| `GET` | `/schema/{resource}/table` | Table column/filter/action schema |
| `GET` | `/schema/{resource}/form` | Form field schema (or wizard) |
| `GET` | `/schema/{resource}/infolist` | Detail view schema |
| `GET` | `/schema/navigation` | Navigation menu schema |

**Versioning:** Send `X-FastPanel-Schema-Version: 1` header (default).

## CRUD Endpoints

| Method | Path | Description | Status |
|--------|------|-------------|--------|
| `GET` | `/api/{resource}` | Paginated list | `200` |
| `POST` | `/api/{resource}` | Create record | `201` |
| `GET` | `/api/{resource}/{id}` | Show record | `200` |
| `PATCH` | `/api/{resource}/{id}` | Update record | `200` |
| `DELETE` | `/api/{resource}/{id}` | Delete record | `200` |
| `PATCH` | `/api/{resource}/{id}/field` | Inline field update | `200` |
| `POST` | `/api/{resource}/bulk-delete` | Bulk delete | `200` |

**Query Parameters (list):**

| Param | Type | Default | Description |
|-------|------|---------|-------------|
| `per_page` | int | `15` | Records per page |
| `page` | int | `1` | Page number (offset pagination) |
| `cursor` | string | — | Cursor (cursor pagination, replaces page) |
| `sort` | string | — | Column to sort by |
| `direction` | `asc`/`desc` | `asc` | Sort direction |
| `search` | string | — | Global search term |
| `filter` | object | — | Column filters (JSON object) |

**Validation errors** return `422` with Laravel's standard error format:

```json
{
    "message": "The name field is required.",
    "errors": {
        "name": ["The name field is required."]
    }
}
```

## Action Endpoints

| Method | Path | Description | Status |
|--------|------|-------------|--------|
| `POST` | `/api/{resource}/{id}/actions/{action}` | Execute row action | `200` |
| `POST` | `/api/{resource}/bulk-actions/{action}` | Execute bulk action | `200` |

Actions support `optimistic()` (instant UI feedback) and `pessimistic()` (wait for response) modes. Long-running actions return `202` with a job ID for status polling.

## Relation Endpoints

| Method | Path | Description | Status |
|--------|------|-------------|--------|
| `GET` | `/api/{resource}/{id}/relations/{relation}` | List related records | `200` |
| `POST` | `/api/{resource}/{id}/relations/{relation}` | Create/attach related | `201` |
| `PATCH` | `/api/{resource}/{id}/relations/{relation}/{relId}` | Update related | `200` |
| `DELETE` | `/api/{resource}/{id}/relations/{relation}/{relId}` | Delete/detach related | `204` |

## Notification Endpoints

| Method | Path | Description |
|--------|------|-------------|
| `GET` | `/api/notifications` | List notifications |
| `POST` | `/api/notifications/{id}/read` | Mark as read |
| `POST` | `/api/notifications/read-all` | Mark all as read |
| `GET` | `/api/notifications/unread-count` | Unread count |
| `GET` | `/api/sse/notifications` | SSE stream for real-time |

## Dashboard Endpoints

| Method | Path | Description |
|--------|------|-------------|
| `GET` | `/api/dashboard` | Dashboard widgets + layout |
| `PUT` | `/api/dashboard/layout` | Save dashboard layout |

## Plugin Endpoints

| Method | Path | Description |
|--------|------|-------------|
| `GET` | `/api/plugins` | List plugins |
| `POST` | `/api/plugins/{name}/toggle` | Enable/disable plugin |
| `GET` | `/api/plugins/{name}/config-schema` | Plugin config schema |
| `GET` | `/api/plugins/{name}/config` | Get plugin config |
| `POST` | `/api/plugins/{name}/config` | Save plugin config |
| `GET` | `/api/plugins/{name}/lifecycle` | Plugin lifecycle info |

## Media Endpoints

| Method | Path | Description |
|--------|------|-------------|
| `POST` | `/api/upload` | Upload file |
| `GET` | `/api/media` | List media |
| `DELETE` | `/api/media/{id}` | Delete media |
| `PUT` | `/api/media/reorder` | Reorder media |

## Theme Endpoints

| Method | Path | Description |
|--------|------|-------------|
| `GET` | `/api/themes` | List themes |
| `POST` | `/api/themes` | Create theme |
| `GET` | `/api/themes/{id}` | Show theme |
| `PUT` | `/api/themes/{id}` | Update theme |
| `DELETE` | `/api/themes/{id}` | Delete theme |
| `POST` | `/api/themes/{id}/apply` | Apply theme |
| `GET` | `/api/themes/{id}/export` | Export theme |
| `POST` | `/api/themes/import` | Import theme |

## Utility Endpoints

| Method | Path | Description |
|--------|------|-------------|
| `GET` | `/api/openapi.json` | OpenAPI specification |
| `GET` | `/api/translations/{locale}` | Translation strings |
| `GET` | `/api/related/{resource}` | Related record search |
| `GET` | `/api/preferences/columns` | Column preferences |
| `POST` | `/api/preferences/columns` | Save column preferences |
| `GET` | `/api/jobs/{id}` | Job status |
| `GET` | `/api/jobs/{id}/stream` | Job progress SSE |
| `GET` | `/api/{resource}/{id}/conflict` | Conflict detection |
| `GET` | `/panel/config` | Panel configuration |

## AI Endpoints

| Method | Path | Description |
|--------|------|-------------|
| `POST` | `/api/ai/generate` | AI content generation |
| `POST` | `/api/ai/custom` | Custom AI prompt |
| `POST` | `/api/ai/stream` | Streaming AI response |

## Export Endpoints

| Method | Path | Description |
|--------|------|-------------|
| `GET` | `/api/{resource}/export/csv` | CSV export |
| `GET` | `/api/{resource}/export/pdf` | PDF export |
| `GET` | `/api/{resource}/export/docx` | DOCX export |
| `GET` | `/api/{resource}/export/xlsx` | XLSX export |
