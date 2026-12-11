<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasTenantId = Schema::hasColumn('fastpanel_job_statuses', 'tenant_id');
        Schema::table('fastpanel_job_statuses', function (Blueprint $table) use ($hasTenantId) {
            if (! $hasTenantId) {
                $table->string('tenant_id')->nullable();
            }

            $table->string('panel_id')->nullable();
            $table->string('resource_slug')->nullable();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('fastpanel_job_statuses', 'panel_id')) {
            return;
        }

        Schema::table('fastpanel_job_statuses', function (Blueprint $table) {
            // A host application may have already added and populated tenant_id.
            $table->dropColumn(['panel_id', 'resource_slug']);
        });
    }
};
