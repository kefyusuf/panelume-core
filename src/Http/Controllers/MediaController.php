<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Panelume\Media\MediaLibraryManager;
use Panelume\Media\MediaRequestHandler;

class MediaController extends Controller
{
    public function __construct(
        private MediaLibraryManager $mediaManager,
        private ?MediaRequestHandler $mediaRequestHandler = null,
    ) {
        $this->mediaRequestHandler ??= new MediaRequestHandler($this->mediaManager);
    }

    public function index(Request $request): JsonResponse
    {
        return $this->mediaRequestHandler->index($request);
    }

    public function destroy(int $id): JsonResponse
    {
        return $this->mediaRequestHandler->destroy($id);
    }

    public function reorder(Request $request): JsonResponse
    {
        return $this->mediaRequestHandler->reorder($request);
    }
}
