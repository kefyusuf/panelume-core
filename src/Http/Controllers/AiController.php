<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Panelume\Ai\AiManager;
use Panelume\Ai\AiRequestHandler;
use Panelume\Ai\AiService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AiController extends Controller
{
    public function __construct(
        private AiService $ai,
        private AiManager $manager,
        private ?AiRequestHandler $aiRequestHandler = null,
    ) {
        $this->aiRequestHandler ??= new AiRequestHandler($this->ai, $this->manager);
    }

    public function generate(Request $request): JsonResponse
    {
        return $this->aiRequestHandler->generate($request);
    }

    public function custom(Request $request): JsonResponse
    {
        return $this->aiRequestHandler->custom($request);
    }

    public function stream(Request $request): StreamedResponse|JsonResponse
    {
        return $this->aiRequestHandler->stream($request);
    }
}
