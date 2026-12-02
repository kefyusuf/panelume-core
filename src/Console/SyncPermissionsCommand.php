<?php

declare(strict_types=1);

namespace Panelume\Console;

use Illuminate\Console\Command;
use Panelume\Resources\ResourceRegistry;
use Panelume\Services\PermissionService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionServiceProvider;

class SyncPermissionsCommand extends Command
{
    protected $signature = 'panelume:sync-permissions
        {--clean : Remove orphan permissions that do not match any registered resource}
        {--resource= : Comma-separated resource slugs to sync (default: all)}';

    protected $description = 'Sync Panelume resource permissions with the database';

    public function __construct(
        private PermissionService $permissionService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        if (!class_exists(PermissionServiceProvider::class)) {
            $this->error('spatie/laravel-permission is not installed. Install with: composer require spatie/laravel-permission');

            return self::FAILURE;
        }

        $resourceSlug = $this->option('resource');
        $slugs = $resourceSlug ? array_map('trim', explode(',', $resourceSlug)) : null;

        $this->info('Synchronizing permissions...');

        $created = $this->permissionService->syncPermissions($slugs);

        $this->info('Done. '.count($created).' permissions created/verified.');

        if (!empty($created)) {
            $this->line('Permissions:');
            foreach ($created as $name) {
                $this->line("  - {$name}");
            }
        }

        if ($this->option('clean')) {
            $this->cleanOrphans();
        }

        return self::SUCCESS;
    }

    private function cleanOrphans(): void
    {
        $registry = app(ResourceRegistry::class);
        $validSlugs = [];

        foreach ($registry->all() as $resource) {
            $validSlugs[] = $resource->slug();
        }

        $allPermissions = Permission::query()->where('name', 'like', 'fastpanel.%')->get();
        $deleted = 0;

        foreach ($allPermissions as $perm) {
            $parts = explode('.', $perm->name);
            $slug = $parts[1] ?? null;

            if ($slug && !in_array($slug, $validSlugs, true)) {
                $perm->delete();
                $deleted++;
                $this->line("  Removed orphan: {$perm->name}");
            }
        }

        $this->line("Removed {$deleted} orphan permission(s).");
    }
}
