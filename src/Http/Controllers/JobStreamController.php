<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Routing\Controller;
use Panelume\Models\JobStatus;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @deprecated Use SseController::stream instead, which uses Laravel's native
 *             response()->eventStream() and integrates with the SseEventBus.
 *             This controller is kept for backward compatibility only and will
 *             be removed in a future version.
 */
class JobStreamController extends Controller
{
    public function sse(string $id): StreamedResponse
    {
        $job = JobStatus::find($id);

        if (!$job) {
            throw new NotFoundHttpException("Job [{$id}] not found.");
        }

        $response = new StreamedResponse(function () use ($id) {
            $maxDuration = 300;
            $startTime = time();
            set_time_limit(0);
            $lastStatus = null;

            while (true) {
                if (connection_aborted()) {
                    break;
                }
                if (time() - $startTime > $maxDuration) {
                    break;
                }
                $current = JobStatus::find($id);

                if (!$current) {
                    echo "event: error\ndata: Job not found\n\n";
                    break;
                }

                $data = json_encode([
                    'id' => $current->id,
                    'status' => $current->status,
                    'progress' => $current->progress,
                    'message' => $current->message,
                ]);

                if ($data !== $lastStatus) {
                    echo "event: progress\ndata: {$data}\n\n";
                    $lastStatus = $data;
                }

                if (in_array($current->status, ['completed', 'failed'])) {
                    break;
                }

                ob_flush();
                flush();
                sleep(2);
            }
        });

        $response->headers->set('Content-Type', 'text/event-stream');
        $response->headers->set('Cache-Control', 'no-cache');
        $response->headers->set('Connection', 'keep-alive');
        $response->headers->set('X-Accel-Buffering', 'no');

        return $response;
    }
}
