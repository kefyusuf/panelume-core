<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fastpanel_activities', function (Blueprint $table) {
            $table->id();
            $table->string('panel_id')->nullable();
            $table->string('resource_slug');
            $table->string('action');
            $table->unsignedBigInteger('record_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->index('resource_slug');
            $table->index('action');
            $table->index('created_at');
            $table->index('panel_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fastpanel_activities');
    }
};
