<?php

declare(strict_types=1);

namespace Panelume\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Panelume\Access\AccessProblem;
use Panelume\Panel\PanelRouteContextResolver;
use Panelume\Resources\Resource;
use Panelume\Resources\ResourceRequestResolver;
use Panelume\Schema\SchemaCompiler;
use Panelume\Schema\SchemaVersion;
use Panelume\Support\RequestId;
use Panelume\Tenancy\TenancyAdapter;

class SchemaController extends Controller
{
    public function __construct(
        private SchemaCompiler $compiler,
        private ResourceRequestResolver $resourceRequestResolver,
        private ?PanelRouteContextResolver $panelRouteContextResolver = null,
        private ?TenancyAdapter $tenancy = null,
    ) {}

    public function show(Request $request, string $resource): JsonResponse
    {
        $resolved = $this->resolve($resource);

        return $this->respond(
            $request,
            $this->decorate(
                $request,
                $resolved,
                $this->compiler->compile($resolved, $this->routePrefix($request)),
            ),
        );
    }

    public function table(Request $request, string $resource): JsonResponse
    {
        $resolved = $this->resolve($resource);

        return $this->respond(
            $request,
            $this->compiler->decorateTableForUser(
                $this->compiler->compileBase($resolved, $this->tenancy?->tenantId()),
                $resolved,
                Auth::user(),
                $this->permissionPrefix($request),
            ),
        );
    }

    public function form(Request $request, string $resource): JsonResponse
    {
        return $this->respond($request, $this->compiler->compileForm($this->resolve($resource)));
    }

    public function infolist(Request $request, string $resource): JsonResponse
    {
        return $this->respond(
            $request,
            $this->compiler->compileInfolist($this->resolve($resource), $this->routePrefix($request)),
        );
    }

    private function resolve(string $resource): Resource
    {
        return $this->resourceRequestResolver->resolveResource($resource);
    }

    private function decorate(Request $request, Resource $resource, array $schema): array
    {
        return $this->compiler->decorateForUser(
            $schema,
            $resource,
            Auth::user(),
            $this->permissionPrefix($request),
        );
    }

    private function routePrefix(Request $request): ?string
    {
        return $this->panelRouteContextResolver?->resolve($request)?->prefix;
    }

    private function permissionPrefix(Request $request): string
    {
        $panel = $this->panelRouteContextResolver?->resolve($request);

        return $panel ? $panel->id : 'fastpanel';
    }

    private function respond(Request $request, array $schema): JsonResponse
    {
        $requested = $request->header('X-FastPanel-Schema-Version', '1');

        if (! SchemaVersion::isSupported($requested)) {
            return AccessProblem::unsupportedSchemaVersion((string) $requested)
                ->toResponse(app(RequestId::class)->for($request));
        }

        $resolved = SchemaVersion::resolveStrict($requested);
        $schema['schemaVersion'] = $resolved;

        return response()
            ->json($schema)
            ->header('X-FastPanel-Schema-Version', $resolved);
    }
}
