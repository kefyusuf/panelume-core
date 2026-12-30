<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Panelume\Notifications\SseEventBus;
use Panelume\Notifications\SseFrameEmitter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SseController extends Controller
{
    private SseFrameEmitter $frameEmitter;

    public function __construct(
        private SseEventBus $eventBus,
        ?SseFrameEmitter $frameEmitter = null,
    ) {
        $this->frameEmitter = $frameEmitter ?? new SseFrameEmitter;
    }

    public function stream(Request $request): StreamedResponse
    {
        if (!config('fastpanel.notifications.sse.enabled', true)) {
            abort(404, 'SSE is disabled.');
        }

        $userId = filter_var($request->user()?->getAuthIdentifier(), FILTER_VALIDATE_INT);
        abort_if($userId === false, 403);
        $duration = max(0, (int) config('fastpanel.notifications.sse.max_duration', 300));
        $limit = (int) config('fastpanel.notifications.sse.max_connections_per_user', 3);
        $lease = $this->eventBus->reserveConnection($userId, $limit, $duration + 30);
        abort_if($lease === null, 429, 'Too many SSE connections. Close other tabs and try again.');

        $response = new StreamedResponse(function () use ($request, $userId, $lease, $duration): void {
            $executionLimit = (int) ini_get('max_execution_time');
            $abortMode = ignore_user_abort(true);

            try {
                if ($request->hasSession() && $request->session()->isStarted()) {
                    $request->session()->save();
                }
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_write_close();
                }
                set_time_limit(0);

                foreach ($this->pollEvents($userId, $lease, $duration) as $event) {
                    $this->frameEmitter->emit($event['type'], $event['data']);
                }

                if (! connection_aborted()) {
                    $this->frameEmitter->emit('close', ['reason' => 'timeout']);
                }
            } finally {
                try {
                    $this->eventBus->releaseConnection($userId, $lease);
                } finally {
                    set_time_limit($executionLimit);
                    ignore_user_abort((bool) $abortMode);
                }
            }
        });
        $response->headers->set('Content-Type', 'text/event-stream');

        $response->headers->set('Cache-Control', 'no-cache');
        $response->headers->set('Connection', 'keep-alive');
        $response->headers->set('X-Accel-Buffering', 'no');

        return $response;
    }

    /**
     * @return \Generator<int, array{type: string, data: mixed}>
     */
    private function pollEvents(int $userId, string $lease, int $duration): \Generator
    {
        $deadline = microtime(true) + $duration;
        $lastHeartbeat = 0;
        $heartbeatInterval = (int) config('fastpanel.notifications.sse.heartbeat_interval', 30);
        $refreshInterval = max(1, (int) config('fastpanel.notifications.sse.refresh_interval', 500));

        while (! connection_aborted() && microtime(true) < $deadline) {
            foreach ($this->eventBus->pollConnection($userId, $lease) as $event) {
                yield $event;
            }

            $now = time();
            if ($now - $lastHeartbeat >= $heartbeatInterval) {
                yield ['type' => 'heartbeat', 'data' => ['timestamp' => $now]];
                $lastHeartbeat = $now;
            }

            $remaining = (int) (($deadline - microtime(true)) * 1_000_000);
            if ($remaining > 0) {
                usleep(min($refreshInterval * 1000, $remaining));
            }
        }
    }
}
