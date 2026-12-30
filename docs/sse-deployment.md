# SSE Deployment Guide

Server-Sent Events (SSE) provide real-time event streaming for Panelume notifications,
job progress updates, and live dashboard widgets.

---

## Architecture Overview

Panelume SSE supports two modes depending on your Laravel setup:

| Mode | Runtime | Event Delivery | Worker Model | Latency |
|------|---------|----------------|--------------|---------|
| **FPM + Cache** | PHP-FPM | Short-polling via shared cache (every ~500ms) | Each SSE connection consumes a full FPM worker | ~500ms |
| **Octane + Redis** | RoadRunner / Swoole | True event-driven via Redis pub/sub | Single process handles many concurrent connections | ~10ms |
| **Reverb** | Laravel Reverb | WebSocket (Pusher protocol) | Separate Reverb server process | ~5ms |

### FPM Mode (Default)

In standard FPM deployments, each SSE connection holds a PHP-FPM worker for its
entire duration. Events are passed between requests through a shared cache
(Redis recommended, file cache for single-server).

**Flow:**
```
Notification Created → Event Listener → CacheEventBus::push()
                                                ↓
SSE Connection → CacheEventBus::poll() ← polling loop (every 500ms)
```

### Octane Mode (Recommended for Production)

With Laravel Octane, one worker handles many concurrent SSE connections.
Redis pub/sub delivers events instantly without polling.

**Flow:**
```
Notification Created → Event Listener → RedisPubSubBus::publish()
                                                ↓
SSE Connection ← Redis subscription ← persistent connection
```

---

## Nginx Configuration

Critical: Nginx **must** disable buffering for SSE endpoints.

```nginx
location /admin/api/sse/ {
    proxy_pass http://your-backend;
    proxy_http_version 1.1;
    proxy_set_header Connection '';
    proxy_buffering off;
    proxy_cache off;
    proxy_read_timeout 3600s;
    proxy_send_timeout 3600s;
    chunked_transfer_encoding on;
    proxy_set_header X-Accel-Buffering no;
}
```

| Directive | Why |
|-----------|-----|
| `proxy_buffering off` | Events arrive immediately, not in batches |
| `proxy_read_timeout 3600s` | Prevents Nginx from closing idle connections |
| `proxy_set_header Connection ''` | Enables HTTP/1.1 keep-alive upstream |
| `X-Accel-Buffering no` | Disables nginx buffering for the upstream |

### Apache (mod_proxy)

```apache
ProxyPass /admin/api/sse/ http://your-backend/ disablereuse=on
SetEnv proxy-sendcl 1
SetEnv proxy-nokeepalive 0
```

### Caddy

```
reverse_proxy /admin/api/sse/* your-backend:8080 {
    transport http {
        read_timeout 3600s
    }
}
```

---

## FPM Worker Calculation

Each SSE connection consumes one FPM child. Calculate required workers:

```
pm.max_children = (concurrent_users × sse_connections) + regular_requests + headroom
```

Example for 200 concurrent admin users, avg 1 SSE connection each + 50 regular requests:

```
pm.max_children = (200 × 1) + 50 + 50 = 300
```

### Worker Pool Sizing

| Concurrent Users | SSE per User | Regular Requests | Headroom | `pm.max_children` |
|-----------------|-------------|-----------------|----------|-------------------|
| 50              | 1           | 20              | 20       | 90                |
| 100             | 1           | 30              | 30       | 160               |
| 200             | 1           | 50              | 50       | 300               |
| 500             | 1           | 100             | 100      | 700               |

> **Warning:** SSE over FPM does not scale to thousands of concurrent users.
> At 500+ concurrent users, consider Octane or Reverb.

### Reduce Connection Count

Browser tabs each create one SSE connection. To minimize:
- Use `max_connections_per_user` config (default: 3)
- Consider a BroadcastChannel-based mechanism to share one SSE connection across tabs

---

## Load Balancer Configuration

SSE requires **sticky sessions** (session affinity) because:
1. The SSE connection is long-lived and pinned to one server
2. The event bus (cache) is shared, but each connection returns to its origin server

### Nginx (upstream)

```nginx
upstream fastpanel {
    ip_hash;  # Sticky by client IP
    server 10.0.0.1:8080;
    server 10.0.0.2:8080;
}
```

### HAProxy

```haproxy
backend fastpanel
    balance source
    server web1 10.0.0.1:8080 check
    server web2 10.0.0.2:8080 check
```

### AWS ALB

Enable **stickiness** (cookie-based) on the target group for port 8080.

---

## Redis Requirement

Shared cache (Redis) is required for multi-server setups:

- **FPM mode:** Redis acts as the event buffer between the web process
  creating notifications and the SSE connection polling for events.
- **Octane mode:** Redis pub/sub channels deliver events to all workers.

**Required Redis configuration:**

```php
// config/cache.php
'default' => env('CACHE_DRIVER', 'redis'),

// config/database.php
'redis' => [
    'client' => 'phpredis',
    'options' => [
        'cluster' => env('REDIS_CLUSTER', 'redis'),
        'prefix' => env('REDIS_PREFIX', 'fastpanel_database_'),
    ],
    'default' => [
        'url' => env('REDIS_URL'),
        'host' => env('REDIS_HOST', '127.0.0.1'),
        'username' => env('REDIS_USERNAME'),
        'password' => env('REDIS_PASSWORD'),
        'port' => env('REDIS_PORT', '6379'),
        'database' => env('REDIS_DB', '0'),
    ],
],
```

**Single-server fallback:** For development or single-server deployments,
Panelume uses the application's default cache driver (file, database, etc.)
via `CacheEventBus`. This works but events may be delayed or lost if using
file cache in multi-process FPM environments.

---

## Octane Setup

### RoadRunner

```yaml
# .rr.yaml
http:
  address: 0.0.0.0:8080
  pool:
    num_workers: 10  # Each worker handles many concurrent SSE connections
    max_jobs: 0       # No job limit (workers stay alive)

  uploads:
    forbid: []

  sse:
    max_duration: 600  # 10 minutes for SSE under Octane
```

### Swoole

```php
// config/octane.php
'server' => env('OCTANE_SERVER', 'swoole'),
'max_execution_time' => 600,
```

For Octane, increase `sse.max_duration` since workers aren't consumed per-connection:

```php
// config/fastpanel.php
'sse' => [
    'max_duration' => 600,      // 10 minutes
    'refresh_interval' => 200,   // Faster polling (200ms)
    'max_connections_per_user' => 5,
    'heartbeat_interval' => 30,
],
```

**Driver selection:** When using Octane with Redis, set the SSE driver to `redis`:

```php
'sse' => [
    'driver' => 'redis', // auto | redis | cache
    // ...
],
```

With `driver: redis`, the `RedisPubSubBus` is used. Events are pushed via
Redis pub/sub and delivered in real-time to all connected SSE clients.

---

## Queue Workers

For queued jobs that dispatch progress events (e.g., Spatie media library
conversions, queued exports), queue workers must be running:

```bash
php artisan queue:work redis --tries=3 --sleep=3
```

These workers process jobs that call `TrackedJob::updateProgress()`, which
pushes SSE events.

---

## Monitoring

### Active SSE Connection Count

Check active SSE connections per user from Redis:

```bash
redis-cli keys 'fastpanel:sse:connections:*'
redis-cli get 'fastpanel:sse:connections:1'
```

Or from the application:

```bash
php artisan tinker
> Cache::get('fastpanel:sse:connections:1');
```

### Stale Connection Cleanup

Cache keys have TTL (5 minutes for connection counts, 1 minute for events).
If a connection drops without proper cleanup, stale counts expire automatically.

### FPM Worker Status

```bash
# Check active PHP-FPM processes
ps aux | grep php-fpm | wc -l

# Detailed FPM status page (if enabled)
curl http://localhost/status
```

### Logging

Enable SSE debug logging by setting log level to debug:

```php
// config/logging.php
'channels' => [
    'stack' => [
        'driver' => 'stack',
        'channels' => ['single'],
        'level' => env('LOG_LEVEL', 'debug'),  // Set to debug for SSE troubleshooting
    ],
],
```

---

## Stream expiry and event delivery

At the configured duration limit the server emits a named `close` frame with reason `timeout`. The mounted notification client closes that connection and opens a fresh one after the initial one-second delay. Recoverable transport failures use exponential delays of 1, 2, 4, 8 and then at most 10 seconds between attempts. This shorter cap limits the remaining timer wait after a long service outage; it also increases sustained retry traffic from roughly one attempt per 30 seconds to one per 10 seconds per disconnected manager. Network establishment and access checks add their own time, so the cap is not an end-to-end recovery guarantee. A heartbeat resets the delay. A terminal transport failure can trigger a check of the current notification access; a confirmed HTTP 401 or 403 stops retries. Unmounting the notification center cancels pending reconnects and closes the stream.

Notification SSE is best-effort live delivery. Notification frames carry no replay cursor. After a gap, use the persisted notification list and unread count to reconcile what the actor can currently see.

Each new EventSource has a ten-second establishment timer. If it remains `CONNECTING` without an `open` or `error`, the manager closes it and starts a fresh attempt immediately: the elapsed establishment window already paced that attempt. An `open` clears the timer, so healthy open streams keep their configured server duration. Transport failure, disconnect and replacement also clear it; stale events cannot clear a newer source's timer. A server that legitimately takes more than ten seconds to return SSE headers may now be retried. Browser timer throttling and network/server work can still add time; this is not a hard end-to-end recovery guarantee.

### Multiple tabs with the cache SSE driver

With `notifications.sse.driver = cache`, each active connection lease receives its own copy of new events addressed to its authenticated actor. Each tab keeps its own stream; closing the first tab does not transfer ownership or interrupt the others. The configured per-user connection limit still applies (three by default). A fourth tab may receive 429.

Pending copies are removed when their connection polls or releases its lease. Idle queues expire after at most one minute, capped by the remaining lease lifetime. A temporary cache-lock timeout leaves the queue untouched for the next poll. This is live fan-out, not durable delivery or replay across disconnected sessions. An offline backlog is handed to the first new connection; tabs that connect later do not replay it.

Cache-backed lease release records the released UUID in one per-actor journal, independently of the actor admission mutex. Journal updates use their own short mutex to preserve concurrent releases; they do not acquire or remove another request's admission lock. Active counts exclude recorded UUIDs, and the registry is pruned on subsequent reservations. Entries are valid only for the original lease lifetime and are pruned when the journal is updated. This avoids both admission-lock starvation during cleanup and a separate database-cache row for every released UUID. A late release cannot remove a replacement lease or another actor's slot. Cache outages, journal-lock timeout or eviction remain operational limits. Reload stream workers together: older workers do not understand the journal and can conservatively count released entries until their original expiry.

Use a cache store shared by the publishing process and all stream workers, with Laravel atomic-lock support. File cache was covered by PHP tests and database cache by the three-tab browser drill. Array cache is process-local and unsuitable for cross-process delivery. Redis-backed cache with the explicit `cache` SSE driver was not runtime-qualified here. The separate `redis`/auto-selected Redis pub/sub driver is unchanged; this qualification does not establish its delivery behavior or add a subscription loop to the polling endpoint.

Reload long-lived publishing and stream workers together when adopting this change. Older publishing code does not populate the new lease queues, so mixed worker versions do not provide the qualified fan-out behavior.

See the source repository's `docs/project/sse-multi-tab-delivery.md` for retained three-tab evidence, driver scope and the isolated reproduction procedure.

## Troubleshooting

### SSE Connection Closes Immediately

**Symptoms:** Browser SSE reconnects every 2-3 seconds.

**Causes:**
1. Nginx `proxy_read_timeout` too low (default: 60s)
2. PHP-FPM `max_execution_time` or `request_terminate_timeout` too low
3. Load balancer closes idle connections

**Solutions:**
```ini
; php.ini
max_execution_time = 0
;
; php-fpm pool config
request_terminate_timeout = 600
```

### Events Not Reaching Browser

**Symptoms:** SSE connection stays open but no events arrive.

**Checks:**
1. Is cache driver shared across all servers? (Multi-server requires Redis)
2. Is the event listener registered? Check `PanelumeServiceProvider::registerEventListeners`
3. Is SSE enabled in config? `config('fastpanel.notifications.sse.enabled')`
4. Check browser dev tools → Network → SSE event stream

### Connection Limit Errors (429)

**Symptoms:** Browser shows HTTP 429 when opening SSE.

**Solutions:**
- Increase `max_connections_per_user` in config
- Close idle browser tabs
- Implement BroadcastChannel sharing (see below)

### BroadcastChannel Tab Sharing

To prevent multiple tabs from creating redundant SSE connections:

```php
// Browser-side: share one SSE connection across tabs
const channel = new BroadcastChannel('fastpanel-sse');
let sseManager = null;

if (!sseManager) {
    sseManager = new SSEManager();
    sseManager.on('*', (msg) => channel.postMessage(msg));
    sseManager.connect();
}

channel.onmessage = (event) => {
    // Dispatch to local listeners
    notificationBus[event.data.type](event.data.title);
};
```

### Debug Mode

Enable detailed SSE debugging:

```php
// config/fastpanel.php
'sse' => [
    'debug' => env('SSE_DEBUG', false),
    // ...
],
```

When debug is enabled, the SSE endpoint logs connection/disconnection and
every dispatched event.
