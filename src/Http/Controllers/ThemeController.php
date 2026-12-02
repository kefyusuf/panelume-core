<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Panelume\Theme\ThemeRequestHandler;
use Panelume\Theme\ThemeService;

class ThemeController extends Controller
{
    public function __construct(
        private ThemeService $themeService,
        private ?ThemeRequestHandler $themeRequestHandler = null,
    ) {
        $this->themeRequestHandler ??= new ThemeRequestHandler($this->themeService);
    }

    public function index(): JsonResponse
    {
        return $this->themeRequestHandler->index();
    }

    public function store(Request $request): JsonResponse
    {
        return $this->themeRequestHandler->store($request);
    }

    public function show(int $id): JsonResponse
    {
        return $this->themeRequestHandler->show($id);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        return $this->themeRequestHandler->update($request, $id);
    }

    public function destroy(int $id): JsonResponse
    {
        return $this->themeRequestHandler->destroy($id);
    }

    public function apply(int $id): JsonResponse
    {
        return $this->themeRequestHandler->apply($id);
    }

    public function export(int $id): JsonResponse
    {
        return $this->themeRequestHandler->export($id);
    }

    public function import(Request $request): JsonResponse
    {
        return $this->themeRequestHandler->import($request);
    }
}
