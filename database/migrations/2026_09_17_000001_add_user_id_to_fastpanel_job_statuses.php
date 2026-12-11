<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('fastpanel_job_statuses')) {
            return;
        }

        if (! Schema::hasColumn('fastpanel_job_statuses', 'user_id')) {
            Schema::table('fastpanel_job_statuses', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('fastpanel_job_statuses', 'user_id')) {
            return;
        }

        Schema::table('fastpanel_job_statuses', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
            $table->dropColumn('user_id');
        });
    }
};
