<?php

declare(strict_types=1);

namespace Panelume\Access;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Panelume\Panel\Panel;
use Panelume\Support\RequestId;
use Symfony\Component\HttpFoundation\Response;

final readonly class PanelAccessResponder implements PanelAccessResponsePort
{
    public function __construct(
        private PanelEntryPointResolver $entryPoints,
        private RequestId $requestIds,
    ) {}

    public function respond(Request $request, Panel $panel, PanelAccessDecision $decision): Response
    {
        $problem = AccessProblem::fromDecision($decision);
        $requestId = $this->requestIds->for($request);

        Log::notice('fastpanel.access.denied', [
            'request_id' => $requestId,
            'panel_id' => $panel->id,
            'code' => $problem->code,
            'status' => $problem->status,
        ]);

        if ($problem->status === 401 && ! $panel->isHeadless() && ! $request->expectsJson()) {
            $entryPoint = $this->entryPoints->resolve($request, $panel);
            if ($entryPoint !== null) {
                $this->entryPoints->rememberIntendedUrl($request, $panel, $entryPoint);

                return new RedirectResponse($entryPoint);
            }
        }

        if ($panel->isHeadless() || $request->expectsJson()) {
            return new JsonResponse(
                $problem->toArray($requestId),
                $problem->status,
                [
                    'Content-Type' => 'application/problem+json',
                    'X-Request-ID' => $requestId,
                ],
            );
        }

        return new Response(
            $this->html($problem),
            $problem->status,
            [
                'Content-Type' => 'text/html; charset=UTF-8',
                'X-Request-ID' => $requestId,
            ],
        );
    }

    private function html(AccessProblem $problem): string
    {
        $title = htmlspecialchars($problem->title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $detail = htmlspecialchars($problem->detail, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return "<!doctype html><html lang=\"en\"><head><meta charset=\"utf-8\"><title>{$title}</title></head>"
            ."<body><main><h1>{$title}</h1><p>{$detail}</p></main></body></html>";
    }
}
