<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\PermissionServiceProvider;

return new class extends Migration
{
    public function up(): void
    {
        if (!class_exists(PermissionServiceProvider::class)) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $guard = config('fastpanel.permissions.guard', 'web');

        Role::findOrCreate('Super Admin', $guard);
        Role::findOrCreate('Admin', $guard);
        Role::findOrCreate('Editor', $guard);
    }

    public function down(): void
    {
        if (!class_exists(PermissionServiceProvider::class)) {
            return;
        }

        Role::whereIn('name', ['Super Admin', 'Admin', 'Editor'])->delete();
    }
};
