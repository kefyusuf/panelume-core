<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('fastpanel_media')) {
            return;
        }

        Schema::create('fastpanel_media', function (Blueprint $table) {
            $table->id();
            $table->string('disk')->default('public');
            $table->string('path');
            $table->string('name');
            $table->unsignedBigInteger('size')->default(0);
            $table->string('mime_type')->nullable();
            $table->string('collection')->default('default');
            $table->string('resource')->nullable();
            $table->unsignedBigInteger('model_id')->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['resource', 'model_id', 'collection']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fastpanel_media');
    }
};
