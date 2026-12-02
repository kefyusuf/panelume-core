<?php

declare(strict_types=1);

namespace Panelume\Media;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UploadRequestHandler
{
    public function __construct(
        private MediaLibraryManager $mediaLibraryManager,
        private ?MediaRequestHandler $mediaRequestHandler = null,
    ) {}

    public function upload(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file' => 'required|file|mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx|max:10240',
            'resource' => 'nullable|string',
            'model_id' => 'nullable|integer|min:0',
            'collection' => 'nullable|string',
        ]);

        $resource = $validated['resource'] ?? null;
        $modelId = (int) ($validated['model_id'] ?? 0);
        if ($modelId > 0) {
            $media = $this->mediaRequestHandler ?? new MediaRequestHandler($this->mediaLibraryManager);
            abort_unless(is_string($resource) && $media->allowsUpload($resource, $modelId), 404);
        }

        $result = $this->mediaLibraryManager->store(
            $request->file('file'),
            $resource,
            $modelId,
            $validated['collection'] ?? null,
        );

        // An unattached file cannot be mutated through the record media routes.
        if ($resource === null || $resource === '' || $modelId === 0) {
            unset($result['id']);
        }

        return response()->json($result, 201);
    }
}
