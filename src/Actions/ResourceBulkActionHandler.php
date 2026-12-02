<?php

declare(strict_types=1);

namespace Panelume\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Panelume\Resources\ResourceRequestResolver;
use Panelume\Tenancy\NullTenancyAdapter;
use Panelume\Tenancy\TenantQueryScope;

class ResourceBulkActionHandler
{
    private TenantQueryScope $tenantScope;

    public function __construct(
        private ResourceRequestResolver $resourceRequestResolver,
        private ?ResourceActionResolver $resourceActionResolver = null,
        private ?ResourceActionExecutionHandler $resourceActionExecutionHandler = null,
        ?TenantQueryScope $tenantScope = null,
    ) {
        $this->resourceActionResolver ??= new ResourceActionResolver;
        $this->resourceActionExecutionHandler ??= new ResourceActionExecutionHandler;
        $this->tenantScope = $tenantScope ?? new TenantQueryScope(new NullTenancyAdapter);
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return array{success: bool, results: array<int, array{id: mixed, success: bool, message: string}>}
     */
    public function handle(
        string $resource,
        string $action,
        array $ids,
        array $payload,
        ?Authenticatable $user,
    ): array {
        $resolvedResource = $this->resourceRequestResolver->resolveResource($resource);
        $resolvedAction = $this->resourceActionResolver->resolve($resolvedResource, $action);
        $modelClass = $resolvedResource->model();
        /** @var iterable<Model> $records */
        $records = $this->tenantScope->apply(
            $resolvedResource,
            $modelClass::query(),
        )->whereIn('id', $ids)->get();

        return $this->resourceActionExecutionHandler->bulk(
            $resolvedResource,
            $action,
            $resolvedAction->action,
            $records,
            $payload,
            $user,
        );
    }
}
