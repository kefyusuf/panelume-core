<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fastpanel_activities', function (Blueprint $table) {
            $table->string('tenant_id')->nullable();
            $table->index(['panel_id', 'tenant_id', 'created_at'], 'fastpanel_activities_scope_idx');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('fastpanel_activities', 'tenant_id')) {
            return;
        }

        Schema::table('fastpanel_activities', function (Blueprint $table) {
            $table->dropIndex('fastpanel_activities_scope_idx');
            $table->dropColumn('tenant_id');
        });
    }
};
