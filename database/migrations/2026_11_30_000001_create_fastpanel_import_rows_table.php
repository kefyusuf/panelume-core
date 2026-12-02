<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fastpanel_import_rows', function (Blueprint $table) {
            $table->string('import_id', 36);
            $table->unsignedInteger('row_number');
            $table->string('outcome', 16);
            $table->longText('detail')->nullable();
            $table->timestamp('created_at');
            $table->primary(['import_id', 'row_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fastpanel_import_rows');
    }
};
