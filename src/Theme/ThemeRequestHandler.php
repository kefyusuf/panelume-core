<?php

declare(strict_types=1);

namespace Panelume\Theme;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Panelume\Access\ExecutionContextHolder;

class ThemeRequestHandler
{
    public function __construct(
        private ThemeService $themeService,
        private ?ExecutionContextHolder $executionContextHolder = null,
    ) {}

    public function index(): JsonResponse
    {
        return response()->json(['data' => $this->themeService->all()]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate(array_merge([
            'name' => 'required|string|max:255',
            'is_active' => 'nullable|boolean',
            'is_dark' => 'nullable|boolean',
        ], ThemeConfigValidator::configRules('nullable|array')));

        $theme = $this->themeService->create($validated);

        return response()->json(['data' => $theme], 201);
    }

    public function show(int $id): JsonResponse
    {
        $theme = $this->themeService->find($id);
        if (! $theme) {
            return response()->json(['message' => 'Theme not found.'], 404);
        }

        return response()->json(['data' => $theme]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate(array_merge([
            'name' => 'sometimes|string|max:255',
            'is_active' => 'sometimes|boolean',
            'is_dark' => 'sometimes|boolean',
        ], ThemeConfigValidator::configRules('sometimes|array')));

        $theme = $this->themeService->update($id, $validated);

        return response()->json(['data' => $theme]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->themeService->delete($id);

        return response()->json(['message' => 'Deleted.']);
    }

    public function apply(int $id): JsonResponse
    {
        $theme = $this->themeService->apply($id);

        return response()->json(['data' => $theme]);
    }

    public function export(int $id): JsonResponse
    {
        $theme = $this->themeService->find($id);
        if (! $theme) {
            return response()->json(['message' => 'Theme not found.'], 404);
        }

        return response()->json($theme->toArray())
            ->header('Content-Disposition', 'attachment; filename="theme-'.$theme->id.'.json"');
    }

    public function import(Request $request): JsonResponse
    {
        $validated = $request->validate(array_merge([
            'name' => 'required|string|max:255',
            'is_active' => 'nullable|boolean',
            'is_dark' => 'nullable|boolean',
        ], ThemeConfigValidator::configRules('required|array')));

        $actorId = $this->resolveActorId($request);
        if ($actorId !== null) {
            $validated['user_id'] = $actorId;
        }

        $theme = $this->themeService->create($validated);

        return response()->json(['data' => $theme], 201);
    }

    private function resolveActorId(Request $request): ?int
    {
        $actor = null;

        if ($this->executionContextHolder !== null) {
            $actor = $this->executionContextHolder->inspect()?->actor;
        } elseif (app()->bound(ExecutionContextHolder::class)) {
            $actor = app(ExecutionContextHolder::class)->inspect()?->actor;
        }

        if ($actor === null) {
            $actor = $request->user();
        }

        if ($actor === null) {
            return null;
        }

        $identifier = method_exists($actor, 'getAuthIdentifier')
            ? $actor->getAuthIdentifier()
            : ($actor->id ?? null);

        return is_numeric($identifier) ? (int) $identifier : null;
    }
}
