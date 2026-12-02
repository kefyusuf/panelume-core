<?php

declare(strict_types=1);

namespace Panelume\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Panelume\Access\ExecutionContextHolder;
use Panelume\Models\Activity;
use Panelume\Panel\PanelRouteContextResolver;
use Panelume\Resources\Resource;
use Panelume\Tenancy\TenancyAdapter;

class ActivityLogger
{
    private const WARNING_INTERVAL_SECONDS = 60;

    /** @var array<string, int> */
    private array $nextWarningAt = [];

    public function logCreated(Resource $resource, Model $record, array $data, ?string $panelId = null): ?Activity
    {
        return $this->log($resource, 'created', $record, [
            'data' => $this->withoutHiddenAttributes($record, $data),
            'record_attributes' => $record->toArray(),
        ], $panelId);
    }

    public function logUpdated(Resource $resource, Model $record, array $original, array $changes, ?string $panelId = null): ?Activity
    {
        $original = $this->withoutHiddenAttributes($record, $original);
        $changes = $this->withoutHiddenAttributes($record, $changes);

        return $this->log($resource, 'updated', $record, [
            'original' => $original,
            'changes' => $changes,
            'diff' => array_filter(
                $changes,
                static fn ($value, $key) => ! array_key_exists($key, $original) || $value !== $original[$key],
                ARRAY_FILTER_USE_BOTH,
            ),
        ], $panelId);
    }

    public function logDeleted(Resource $resource, Model $record, ?string $panelId = null): ?Activity
    {
        return $this->log($resource, 'deleted', $record, [
            'record_attributes' => $record->toArray(),
        ], $panelId);
    }

    /** @param mixed $user */
    public function logAuthEvent(string $action, $user, array $payload = [], ?string $panelId = null): ?Activity
    {
        try {
            $userId = $user !== null
                ? (method_exists($user, 'getKey') ? $user->getKey() : $user->id)
                : null;

            return $this->persist([
                'panel_id' => $panelId,
                'resource_slug' => 'auth',
                'action' => $action,
                'record_id' => $userId,
                'user_id' => $userId,
                'payload' => $payload,
            ]);
        } catch (\Exception) {
            $this->warnWriteFailed('auth');

            return null;
        }
    }

    private function withoutHiddenAttributes(Model $record, array $attributes): array
    {
        return array_diff_key($attributes, array_fill_keys($record->getHidden(), true));
    }

    private function log(Resource $resource, string $action, Model $record, array $payload, ?string $panelId = null): ?Activity
    {
        try {
            return $this->persist([
                'panel_id' => $panelId,
                'resource_slug' => $resource->slug(),
                'action' => $action,
                'record_id' => $record->getKey(),
                'user_id' => Auth::id(),
                'payload' => $payload,
            ]);
        } catch (\Exception) {
            $this->warnWriteFailed('resource');

            return null;
        }
    }

    private function persist(array $attributes): Activity
    {
        $attributes['panel_id'] = $this->panelId() ?? $attributes['panel_id'];
        $patterns = config('fastpanel.audit.sensitive_key_fragments', ['password', 'secret', 'token']);
        $patterns = array_values(array_filter((array) $patterns, static fn ($pattern) => is_string($pattern) && $pattern !== ''));
        $attributes['payload'] = $this->withoutSensitiveKeys($attributes['payload'], $patterns);
        $attributes['tenant_id'] = app()->bound(TenancyAdapter::class) ? app(TenancyAdapter::class)->tenantId() : null;

        $query = Activity::query();
        $connection = $query->getModel()->getConnection();

        // A failed SQL statement can abort the caller's transaction without a savepoint.
        return $connection->transactionLevel() > 0
            ? $connection->transaction(fn () => $query->create($attributes))
            : $query->create($attributes);
    }

    /** @param list<string> $patterns */
    private function withoutSensitiveKeys(array $values, array $patterns): array
    {
        foreach ($values as $key => $value) {
            foreach ($patterns as $pattern) {
                if (is_string($key) && stripos($key, $pattern) !== false) {
                    unset($values[$key]);

                    continue 2;
                }
            }

            if (is_array($value)) {
                $values[$key] = $this->withoutSensitiveKeys($value, $patterns);
            }
        }

        return $values;
    }

    private function panelId(): ?string
    {
        $context = app()->bound(ExecutionContextHolder::class)
            ? app(ExecutionContextHolder::class)->inspect()
            : null;
        if ($context !== null) {
            return $context->panel->id;
        }

        $request = app()->bound('request') ? app('request') : null;

        return $request instanceof Request && app()->bound(PanelRouteContextResolver::class)
            ? app(PanelRouteContextResolver::class)->resolveTrusted($request)?->id
            : null;
    }

    private function warnWriteFailed(string $source): void
    {
        $now = hrtime()[0];
        if ($now < ($this->nextWarningAt[$source] ?? 0)) {
            return;
        }

        $this->nextWarningAt[$source] = $now + self::WARNING_INTERVAL_SECONDS;

        try {
            Log::warning('fastpanel.audit.write_failed', ['source' => $source]);
        } catch (\Throwable) {
            // A logging channel failure must also leave the main operation intact.
        }
    }
}
