<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Panelume\Dashboard\DashboardLayoutService;
use Panelume\Dashboard\DashboardManager;

class DashboardController extends Controller
{
    public function __construct(
        private DashboardManager $manager,
        private DashboardLayoutService $layoutService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()?->id;
        $panelId = $request->input('panel_id', 'admin');

        $layout = $userId ? $this->layoutService->get($userId, $panelId) : null;
        $filters = $this->resolveFilters($request, $layout?->layout);

        return response()->json([
            ...$this->manager->renderPayload($filters),
            'layout' => $layout?->layout,
        ]);
    }

    public function storeLayout(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'panel_id' => 'required|string',
            'layout' => 'required|array',
            'layout.widgets' => 'present|array',
            'layout.hidden' => 'present|array',
            'layout.filters' => 'sometimes|array',
        ]);

        $userId = $request->user()->id;
        $layout = $this->layoutService->save($userId, $validated['panel_id'], $validated['layout']);

        return response()->json(['data' => $layout]);
    }

    /**
     * Phase 14 — request query/body filters win over persisted layout filters.
     *
     * @return array<string, mixed>
     */
    private function resolveFilters(Request $request, ?array $layout): array
    {
        $persisted = [];
        if (is_array($layout) && isset($layout['filters']) && is_array($layout['filters'])) {
            $persisted = $layout['filters'];
        }

        $fromQuery = $request->query('filters');
        if (is_string($fromQuery) && $fromQuery !== '') {
            $decoded = json_decode($fromQuery, true);
            $fromQuery = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($fromQuery)) {
            $fromQuery = [];
        }

        $fromBody = $request->input('filters');
        if (! is_array($fromBody)) {
            $fromBody = [];
        }

        return array_merge($persisted, $fromQuery, $fromBody);
    }
}
