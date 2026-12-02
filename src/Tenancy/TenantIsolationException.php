<?php

declare(strict_types=1);

namespace Panelume\Tenancy;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Panelume\Access\AccessProblem;
use Panelume\Access\PanelAccessDecision;
use Panelume\Support\RequestId;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Fail-closed tenant isolation error (403 FP_PANEL_ACCESS_DENIED).
 */
final class TenantIsolationException extends HttpException
{
    public function __construct(string $message = 'Tenant context is required for this resource.')
    {
        parent::__construct(403, $message);
    }

    public function render(Request $request): JsonResponse|false
    {
        if (! $request->expectsJson()) {
            return false;
        }

        return AccessProblem::fromDecision(PanelAccessDecision::panelAccessDenied('tenant_context_unavailable'))
            ->toResponse(app(RequestId::class)->for($request));
    }

    public function statusCode(): int
    {
        return 403;
    }

    public function problemCode(): string
    {
        return 'FP_PANEL_ACCESS_DENIED';
    }
}
