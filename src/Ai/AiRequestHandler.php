<?php

declare(strict_types=1);

namespace Panelume\Ai;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AiRequestHandler
{
    public function __construct(
        private AiService $aiService,
        private AiManager $aiManager,
    ) {}

    public function generate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'field' => 'required|string|max:255',
            'label' => 'required|string|max:255',
            'value' => 'nullable|string|max:16000',
            'context' => 'nullable|string|max:16000',
        ]);

        if (!$this->aiService->isConfigured()) {
            return response()->json(['error' => 'AI not configured.'], 400);
        }

        $result = $this->aiService->generateForField(
            $validated['field'],
            $validated['label'],
            $validated['value'] ?? null,
            $validated['context'] ?? ''
        );

        if (isset($result['error'])) {
            return response()->json($result, 400);
        }

        return response()->json($result);
    }

    public function custom(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'prompt' => 'required|string|max:8000',
            'context' => 'nullable|string|max:16000',
        ]);

        if (!$this->aiService->isConfigured()) {
            return response()->json(['error' => 'AI not configured.'], 400);
        }

        $result = $this->aiService->generate($validated['prompt'], $validated['context'] ?? null);

        if (isset($result['error'])) {
            return response()->json($result, 400);
        }

        return response()->json($result);
    }

    public function stream(Request $request): StreamedResponse|JsonResponse
    {
        $validated = $request->validate([
            'prompt' => 'required|string|max:8000',
            'context' => 'nullable|string|max:16000',
        ]);

        if (!$this->aiService->isConfigured()) {
            return response()->json(['error' => 'AI not configured.'], 400);
        }

        return response()->stream(function () use ($validated) {
            try {
                foreach ($this->aiManager->driver()->stream($validated['prompt'], [
                    'context' => $validated['context'] ?? null,
                ]) as $chunk) {
                    if (!is_string($chunk) || $chunk === '') {
                        continue;
                    }

                    echo "event: chunk\n";
                    echo 'data: '.json_encode([
                        'content' => $chunk,
                    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n\n";

                    if (function_exists('ob_flush')) {
                        @ob_flush();
                    }

                    flush();
                }

                echo "event: done\n";
                echo "data: [DONE]\n\n";
            } catch (\Throwable $e) {
                report($e);

                echo "event: error\n";
                echo 'data: '.json_encode([
                    'error' => 'AI request failed.',
                ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n\n";
            }
        }, 200, [
            'Cache-Control' => 'no-cache',
            'Content-Type' => 'text/event-stream',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
