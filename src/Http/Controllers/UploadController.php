<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Panelume\Media\MediaLibraryManager;
use Panelume\Media\UploadRequestHandler;

class UploadController extends Controller
{
    public function __construct(
        private MediaLibraryManager $mediaManager,
        private ?UploadRequestHandler $uploadRequestHandler = null,
    ) {
        $this->uploadRequestHandler ??= new UploadRequestHandler($this->mediaManager);
    }

    public function upload(Request $request): JsonResponse
    {
        return $this->uploadRequestHandler->upload($request);
    }
}
