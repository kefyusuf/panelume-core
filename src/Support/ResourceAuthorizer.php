<?php

declare(strict_types=1);

namespace Panelume\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Panelume\Access\ExecutionContextHolder;
use Panelume\Resources\Resource;

/**
 * Single authorization seam for resources.
 *
 * Resolution order mirrors Gate semantics plus the bundled Spatie layer:
 *   1. unauthenticated user            => false
 *   2. super-admin role bypass         => true
 *   3. Spatie "{panel}.{slug}.{ability}" permission => true
 *   4. Laravel Gate (policies + defined abilities + before-hooks) => as evaluated
 *   5. otherwise                       => false
 *
 * Consumers: SchemaCompiler (userCan payload), NavigationBuilder (nav
 * filtering), resource-page Blade flags, and API enforcement via the
 * controllers' standard authorize() calls — all now read this one seam.
 */
class ResourceAuthorizer
{
    public const ABILITIES = ['viewAny', 'view', 'create', 'update', 'delete'];

    private const SPATIE_ABILITY = [
        'viewAny' => 'view_any',
        'view' => 'view',
        'create' => 'create',
        'update' => 'update',
        'delete' => 'delete',
    ];

    private ?string $superAdminRole = null;

    public function __construct(
        ?string $superAdminRole = null,
    ) {
        // Resolved lazily: instances may be constructed before the app is
        // fully bootstrapped (unit tests, early schema compilation).
        $this->superAdminRole = $superAdminRole;
    }

    public function authorizeRequestRecord(string $ability, Resource $resource, Model $record): void
    {
        $context = app()->bound(ExecutionContextHolder::class)
            ? app(ExecutionContextHolder::class)->inspect()
            : null;
        if ($context !== null) {
            abort_unless($context->panel->hasResource($resource), 404);
        }

        $actor = $context === null ? Auth::user() : $context->actor;
        abort_unless($this->allows($actor, $ability, $resource, $context?->panel->id, $record), 403);
    }

    /**
     * @param  Model|null  $record  Row-level target when
     *                              the ability is record-scoped; class-level check is used when null.
     */
    public function allows(
        object|string|null $user,
        string $ability,
        Resource $resource,
        ?string $panelId = null,
        ?Model $record = null,
    ): bool {
        if ($user === null || ! in_array($ability, self::ABILITIES, true)) {
            return false;
        }

        if ($this->isSuperAdmin($user)) {
            return true;
        }

        if ($this->spatieAllows($user, $ability, $resource, $panelId)) {
            return true;
        }

        // Class-level checks resolve a throwaway instance so row-scoped
        // policy signatures (…, Model $record) stay satisfiable.
        $target = $record ?? app($resource->model());

        return $this->gateAllows($user, $ability, $target);
    }

    /**
     * Class-level capability flags for the schema payload / UI affordances.
     * Returns [] for guests, preserving the historical payload contract.
     *
     * @return array{viewAny: bool, view: bool, create: bool, update: bool, delete: bool}|array<never, never>
     */
    public function capabilities(object|string|null $user, Resource $resource, ?string $panelId = null): array
    {
        if ($user === null) {
            return [];
        }

        return array_combine(
            self::ABILITIES,
            array_map(
                fn (string $ability): bool => $this->allows($user, $ability, $resource, $panelId),
                self::ABILITIES,
            ),
        );
    }

    /**
     * Some consumers (plain-PHPUnit schema cache tests) construct the
     * authorizer outside a bootstrapped app; degrade gracefully there.
     */
    private function configuredSuperAdminRole(): string
    {
        try {
            return config('fastpanel.permissions.super_admin_role', 'Super Admin');
        } catch (\Throwable) {
            return 'Super Admin';
        }
    }

    private function isSuperAdmin(object|string|null $user): bool
    {
        $this->superAdminRole ??= $this->configuredSuperAdminRole();

        return is_object($user)
            && method_exists($user, 'hasRole')
            && $user->hasRole($this->superAdminRole);
    }

    private function spatieAllows(
        object|string|null $user,
        string $ability,
        Resource $resource,
        ?string $panelId,
    ): bool {
        if (! is_object($user) || ! method_exists($user, 'hasPermissionTo')) {
            return false;
        }

        $slug = $resource->slug();
        $base = $panelId ? "{$panelId}.{$slug}" : $slug;

        return $user->hasPermissionTo("{$base}.".self::SPATIE_ABILITY[$ability]);
    }

    /**
     * Policies may type-hint the record parameter; class-string checks on
     * row-scoped abilities then raise TypeError. Treat that signature
     * mismatch as "not allowed at class level" rather than crashing the
     * schema decoration.
     */
    private function gateAllows(mixed $user, string $ability, mixed $target): bool
    {
        // Gate's contract requires an authenticatable instance; duck-typed
        // users are served by the Spatie layer above.
        if (! $user instanceof Authenticatable) {
            return false;
        }

        try {
            return Gate::forUser($user)->allows($ability, $target);
        } catch (\TypeError) {
            return false;
        }
    }
}
