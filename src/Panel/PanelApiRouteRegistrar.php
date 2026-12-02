<?php

declare(strict_types=1);

namespace Panelume\Panel;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Routing\Route as IlluminateRoute;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Panelume\Access\AccessChannel;
use Panelume\Access\PanelOperation;
use Panelume\Access\PanelOperationRegistry;
use Panelume\Access\PanelRouteMetadata;
use Panelume\Panel\Routes\RouteFamily;
use Panelume\Panel\Routes\RouteFamilyCatalog;
use Panelume\Resources\Resource;
use Panelume\Resources\ResourceRegistry;
use Panelume\Resources\StrictRecordIdList;
use Panelume\Support\ResourceAuthorizer;
use Panelume\Tenancy\NullTenancyAdapter;
use Panelume\Tenancy\TenantQueryScope;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Composes panel route families and resolves dynamic Operation authorization
 * for resource / relation / action templates.
 */
class PanelApiRouteRegistrar
{
    /** @var array<string, PanelOperation> */
    private array $registeredOperations = [];

    /** @var list<RouteFamily> */
    private array $families;

    private TenantQueryScope $tenantScope;

    public function __construct(
        private PanelOperationRegistry $operations,
        private ResourceRegistry $resources,
        private ResourceAuthorizer $resourceAuthorizer,
        ?array $families = null,
        ?TenantQueryScope $tenantScope = null,
    ) {
        $this->families = $families ?? RouteFamilyCatalog::default();
        $this->tenantScope = $tenantScope ?? new TenantQueryScope(new NullTenancyAdapter);
        $this->primeOperations();
    }

    public function register(Panel $panel, PanelRouteRegistrar $registrar): void
    {
        foreach ($this->families as $family) {
            $family->register($this, $panel, $registrar);
        }
    }

    private function primeOperations(): void
    {
        foreach ($this->families as $family) {
            $family->prime($this);
        }
    }

    public function primeResourceReadOperations(): void
    {
        foreach ($this->resources->all() as $resource) {
            foreach (['index', 'show'] as $verb) {
                $key = "resource.{$resource->slug()}.{$verb}";
                $this->registeredOperations[$key] ??= $this->operations->registerResource(
                    $resource->slug(),
                    $verb,
                    publicCapable: true,
                    authorizer: fn (?object $actor): bool => $actor === null
                        || $this->authorizeExactResource($actor, $resource, $verb),
                );
            }
        }
    }

    /** @param array{class-string, string}|class-string $action */
    public function route(PanelRouteRegistrar $registrar, Panel $panel, string $method, string $uri, array|string $action, string $operation): IlluminateRoute
    {
        return $registrar->attachAccessMetadata(
            Route::match([$method], $uri, $action),
            $panel,
            $panel->isHeadless() ? AccessChannel::HeadlessToken : AccessChannel::WebSession,
            $this->registeredOperations[$operation],
        );
    }

    /** Public-readable core operation (unauthenticated capable). */
    public function corePublic(string $family, string $verb): PanelOperation
    {
        return $this->core($family, $verb, static fn (?object $actor): bool => true, publicCapable: true);
    }

    /** Core operation requiring any authenticated Actor. */
    public function coreAuth(string $family, string $verb): PanelOperation
    {
        return $this->core($family, $verb, static fn (?object $actor): bool => $actor !== null);
    }

    /** Core operation requiring a named Gate for the Actor. */
    public function coreGate(string $family, string $verb, string $ability): PanelOperation
    {
        return $this->core($family, $verb, fn (?object $actor): bool => $this->requiredGate($actor, $ability));
    }

    /** Core operation requiring a resolved Resource on the route and a named Gate. */
    public function coreResourceGate(string $family, string $verb, string $ability): PanelOperation
    {
        return $this->core($family, $verb, fn (?object $actor): bool => $this->resourceGate($actor, $ability));
    }

    /** Core operation authorized by a Resource ability (viewAny, create, …). */
    public function coreResource(string $family, string $verb, string $ability): PanelOperation
    {
        return $this->core($family, $verb, fn (?object $actor): bool => $this->resourceAllows($actor, $ability));
    }

    /** @param Closure(?object, PanelOperation): bool $authorizer */
    public function core(string $family, string $verb, Closure $authorizer, bool $publicCapable = false): PanelOperation
    {
        $key = "panel.{$family}.{$verb}";

        return $this->registeredOperations[$key] ??= $this->operations->registerCore($family, $verb, $publicCapable, $authorizer);
    }

    public function resolveOperation(Request $request, PanelOperation $template): PanelOperation
    {
        return match ($template->canonicalKey()) {
            'panel.resource.create-form-options' => $this->exactResourceOperation($request, 'create-form-options'),
            'panel.resource.edit-form-options' => $this->exactResourceOperation($request, 'edit-form-options'),
            'panel.resource.index' => $this->exactResourceOperation($request, 'index'),
            'panel.resource.show' => $this->exactResourceOperation($request, 'show'),
            'panel.resource.store' => $this->exactResourceOperation($request, 'store'),
            'panel.resource.update' => $this->exactResourceOperation($request, 'update'),
            'panel.resource.delete' => $this->exactResourceOperation($request, 'delete'),
            'panel.resource.bulk-delete' => $this->exactResourceOperation($request, 'bulk-delete'),
            'panel.resource.inline-update' => $this->exactResourceOperation($request, 'inline-update'),
            'panel.resource.import-preview' => $this->exactResourceOperation($request, 'import-preview'),
            'panel.resource.import-start' => $this->exactResourceOperation($request, 'import-start'),
            'panel.resource.import-failed' => $this->exactResourceOperation($request, 'import-failed'),
            'panel.export.queue-csv' => $this->exactResourceOperation($request, 'export-queue-csv'),
            'panel.export.queue' => $this->exactResourceOperation($request, 'export-queue'),
            'panel.export.download' => $this->exactResourceOperation($request, 'export-download'),
            'panel.conflict.check' => $this->exactResourceOperation($request, 'conflict'),
            'panel.related.search' => $this->exactResourceOperation($request, 'related-search'),
            'panel.export.csv' => $this->exactResourceOperation($request, 'export-csv'),
            'panel.export.pdf' => $this->exactResourceOperation($request, 'export-pdf'),
            'panel.export.docx' => $this->exactResourceOperation($request, 'export-docx'),
            'panel.export.xlsx' => $this->exactResourceOperation($request, 'export-xlsx'),
            'panel.relation.index' => $this->exactRelationOperation($request, 'index'),
            'panel.relation.store' => $this->exactRelationOperation($request, 'store'),
            'panel.relation.update' => $this->exactRelationOperation($request, 'update'),
            'panel.relation.delete' => $this->exactRelationOperation($request, 'delete'),
            'panel.action.execute', 'panel.action.prepare', 'panel.action.bulk' => $this->exactActionOperation($request),
            'panel.soft-delete.restore' => $this->exactResourceOperation($request, 'restore'),
            'panel.soft-delete.force-delete' => $this->exactResourceOperation($request, 'force-delete'),
            'panel.soft-delete.bulk-restore' => $this->exactResourceOperation($request, 'bulk-restore'),
            'panel.soft-delete.bulk-force-delete' => $this->exactResourceOperation($request, 'bulk-force-delete'),
            default => $template,
        };
    }

    public static function isDynamicTemplate(PanelOperation $operation): bool
    {
        return in_array($operation->canonicalKey(), [
            'panel.resource.index', 'panel.resource.show', 'panel.resource.store',
            'panel.resource.update', 'panel.resource.delete', 'panel.resource.bulk-delete',
            'panel.resource.inline-update', 'panel.conflict.check', 'panel.related.search',
            'panel.resource.import-preview', 'panel.resource.import-start', 'panel.resource.import-failed',
            'panel.export.queue-csv', 'panel.export.queue', 'panel.export.download',
            'panel.export.csv', 'panel.export.pdf', 'panel.export.docx', 'panel.export.xlsx',
            'panel.relation.index', 'panel.relation.store', 'panel.relation.update',
            'panel.relation.delete', 'panel.action.execute', 'panel.action.prepare', 'panel.action.bulk',
            'panel.soft-delete.restore', 'panel.soft-delete.force-delete',
            'panel.soft-delete.bulk-restore', 'panel.soft-delete.bulk-force-delete',
        ], true);
    }

    private function exactResourceOperation(Request $request, string $verb): PanelOperation
    {
        $resource = $this->routeResource($request);
        $key = "resource.{$resource->slug()}.{$verb}";

        return $this->registeredOperations[$key] ??= $this->operations->registerResource(
            $resource->slug(),
            $verb,
            authorizer: fn (?object $actor): bool => $this->authorizeExactResource(
                $actor,
                $this->routeResource(request()),
                $verb,
            ),
        );
    }

    private function exactRelationOperation(Request $request, string $verb): PanelOperation
    {
        $resource = $this->routeResource($request);
        $relation = $request->route('relation');
        if (! is_string($relation) || ! $this->resourceRegistry()->hasRelationIdentity($resource->slug(), $relation)) {
            throw new NotFoundHttpException('Panelume relation not found.');
        }
        $key = "resource.{$resource->slug()}.relation.{$relation}.{$verb}";

        return $this->registeredOperations[$key] ??= $this->operations->registerRelation(
            $resource->slug(),
            $relation,
            $verb,
            authorizer: fn (?object $actor): bool => $this->requiredGate($actor, 'manageFastPanelRelations'),
        );
    }

    private function exactActionOperation(Request $request): PanelOperation
    {
        $resource = $this->routeResource($request);
        $action = $request->route('action');
        if (! is_string($action) || ! $this->resourceRegistry()->hasActionIdentity($resource->slug(), $action)) {
            throw new NotFoundHttpException('Panelume action not found.');
        }
        $verb = $request->isMethod('GET') ? 'prepare' : 'execute';
        $key = "resource.{$resource->slug()}.action.{$action}.{$verb}";

        return $this->registeredOperations[$key] ??= $this->operations->registerAction(
            $resource->slug(),
            $action,
            authorizer: function (?object $actor): bool {
                if (! $this->requiredGate($actor, 'executeFastPanelActions')) {
                    return false;
                }

                $resource = $this->routeResource(request());

                return request()->route('id') === null
                    ? $this->bulkActionRecordsAllow($actor, $resource)
                    : $this->recordAllows($actor, 'update', $resource);
            },
            verb: $verb,
        );
    }

    private function routeResource(Request $request): Resource
    {
        $slug = $request->route('resource');
        $registry = $this->resourceRegistry();
        $resource = is_string($slug) ? $registry->findBySlug($slug) : null;
        if ($resource === null) {
            throw new NotFoundHttpException('Panelume resource not found.');
        }

        return $resource;
    }

    private function resourceRegistry(): ResourceRegistry
    {
        return app(ResourceRegistry::class);
    }

    private function authorizeExactResource(?object $actor, Resource $resource, string $verb): bool
    {
        if (in_array($verb, ['create-form-options', 'edit-form-options'], true)) {
            $panelId = $this->trustedPanelId();
            if ($panelId === null || ! app(PanelRegistry::class)->findById($panelId)?->hasResource($resource)) {
                return false;
            }
        }

        return match ($verb) {
            'index', 'related-search', 'export-csv', 'export-pdf', 'export-docx', 'export-xlsx', 'export-queue-csv', 'export-queue', 'export-download' => $this->resourceAuthorizer->allows($actor, 'viewAny', $resource, $this->trustedPanelId()),
            'store', 'create-form-options', 'import-preview', 'import-start', 'import-failed' => $this->resourceAuthorizer->allows($actor, 'create', $resource, $this->trustedPanelId()),
            'show' => $this->recordAllows($actor, 'view', $resource),
            'update', 'inline-update', 'edit-form-options' => $this->recordAllows($actor, 'update', $resource),
            'delete' => $this->recordAllows($actor, 'delete', $resource),
            'conflict' => $this->recordAllows($actor, 'view', $resource),
            'bulk-delete' => $this->bulkRecordsAllow($actor, 'delete', $resource),
            'restore' => $this->softDeleteRecordAllows($actor, 'restore', $resource),
            'force-delete' => $this->softDeleteRecordAllows($actor, 'forceDelete', $resource),
            'bulk-restore' => $this->bulkSoftDeleteRecordsAllow($actor, 'restore', $resource),
            'bulk-force-delete' => $this->bulkSoftDeleteRecordsAllow($actor, 'forceDelete', $resource),
            default => false,
        };
    }

    private function softDeleteRecordAllows(?object $actor, string $ability, Resource $resource): bool
    {
        $id = request()->route('id');
        if (! is_scalar($id) || ! $actor instanceof Authenticatable || ! Gate::has($ability)) {
            return false;
        }

        try {
            $record = $this->scopedRecordQuery($resource, withTrashed: true)->find($id);

            return $record !== null && Gate::forUser($actor)->allows($ability, $record);
        } catch (Throwable) {
            return false;
        }
    }

    private function bulkSoftDeleteRecordsAllow(?object $actor, string $ability, Resource $resource): bool
    {
        $ids = request()->input('ids', []);
        if (! is_array($ids) || $ids === [] || ! $actor instanceof Authenticatable || ! Gate::has($ability)) {
            return false;
        }

        $normalized = [];
        foreach ($ids as $id) {
            if ((! is_int($id) && ! is_string($id)) || preg_match('/\A[1-9][0-9]*\z/D', (string) $id) !== 1) {
                return false;
            }
            $normalized[] = (string) $id;
        }
        if (count(array_unique($normalized)) !== count($normalized)) {
            return false;
        }

        try {
            $records = $this->scopedRecordQuery($resource, withTrashed: true)->whereKey($normalized)->get();
        } catch (Throwable) {
            return false;
        }
        if ($records->count() !== count($normalized)) {
            return false;
        }
        foreach ($records as $record) {
            if (! Gate::forUser($actor)->allows($ability, $record)) {
                return false;
            }
        }

        return true;
    }

    private function recordAllows(?object $actor, string $ability, Resource $resource): bool
    {
        $id = request()->route('id');
        $query = $this->scopedRecordQuery($resource);
        if (! StrictRecordIdList::isValid($query->getModel(), $id)) {
            return false;
        }
        $record = $query->find($id);

        return $record !== null
            && $this->resourceAuthorizer->allows($actor, $ability, $resource, $this->trustedPanelId(), $record);
    }

    private function bulkRecordsAllow(?object $actor, string $ability, Resource $resource): bool
    {
        $query = $this->scopedRecordQuery($resource);
        $ids = StrictRecordIdList::normalize(request()->input('ids', []), $query->getModel());
        if ($ids === null) {
            return false;
        }
        $records = $query->whereKey($ids)->get();
        if ($records->count() !== count($ids)) {
            return false;
        }

        foreach ($records as $record) {
            if (! $this->resourceAuthorizer->allows($actor, $ability, $resource, $this->trustedPanelId(), $record)) {
                return false;
            }
        }

        return true;
    }

    private function bulkActionRecordsAllow(?object $actor, Resource $resource): bool
    {
        $ids = request()->input('ids', []);
        if (! is_array($ids) || $ids === []) {
            return false;
        }
        $normalized = [];
        foreach ($ids as $id) {
            if ((! is_int($id) && ! is_string($id)) || preg_match('/\A[1-9][0-9]*\z/D', (string) $id) !== 1) {
                return false;
            }
            $normalized[] = (string) $id;
        }
        if (count(array_unique($normalized)) !== count($normalized)) {
            return false;
        }
        $records = $this->scopedRecordQuery($resource)->whereKey($normalized)->get();
        if ($records->count() !== count($normalized)) {
            return false;
        }
        foreach ($records as $record) {
            if (! $this->resourceAuthorizer->allows($actor, 'update', $resource, $this->trustedPanelId(), $record)) {
                return false;
            }
        }

        return true;
    }

    private function scopedRecordQuery(Resource $resource, bool $withTrashed = false): Builder
    {
        $model = $resource->model();
        $query = $withTrashed ? $model::withTrashed() : $model::query();

        return $this->tenantScope->apply($resource, $query);
    }

    private function resourceAllows(?object $actor, string $ability): bool
    {
        $resource = $this->registeredRouteResource();

        return $resource !== null && $this->resourceAuthorizer->allows($actor, $ability, $resource, $this->trustedPanelId());
    }

    private function resourceGate(?object $actor, string $ability): bool
    {
        return $this->registeredRouteResource() !== null && $this->requiredGate($actor, $ability);
    }

    private function registeredRouteResource(): ?Resource
    {
        $slug = request()->route('resource');

        return is_string($slug) ? $this->resources->findBySlug($slug) : null;
    }

    private function trustedPanelId(): ?string
    {
        /** @var mixed $route */
        $route = request()->route();
        if (! is_object($route) || ! method_exists($route, 'getAction')) {
            return null;
        }

        $metadata = $route->getAction(PanelRouteMetadata::ACTION_KEY);

        return is_array($metadata) && is_string($metadata['panel_id'] ?? null) ? $metadata['panel_id'] : null;
    }

    private function requiredGate(?object $actor, string $ability): bool
    {
        return $actor !== null && Gate::has($ability) && $this->gateAllows($actor, $ability);
    }

    private function gateAllows(object $actor, string $ability): bool
    {
        if (! $actor instanceof Authenticatable) {
            return false;
        }

        try {
            return Gate::forUser($actor)->allows($ability);
        } catch (Throwable) {
            return false;
        }
    }
}
