<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name');                        // "Turno Mañana"
            $table->time('start_time');                    // 08:00:00
            $table->time('end_time');                      // 17:00:00
            $table->integer('tolerance_minutes')->default(0);
            $table->json('days_of_week');                  // [1,2,3,4,5] (Lun-Vie)
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index('company_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shifts');
    }
};