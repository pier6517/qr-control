<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->enum('type', ['in', 'out', 'absence']); // Tipo de registro
            $table->timestamp('timestamp');                  // Momento exacto
            $table->tinyInteger('day_of_week');              // 0=Dom, 1=Lun... 6=Sab
            $table->boolean('is_late')->default(false);
            $table->integer('delay_minutes')->default(0);
            $table->boolean('is_auto')->default(false);      // true = falta automática
            $table->string('qr_token_used', 64)->nullable(); // Token usado en el escaneo
            $table->string('ip_address', 45)->nullable();
            $table->string('registered_by')->nullable();     // 'qr_scan' | 'manual' | 'system'
            $table->text('notes')->nullable();
            $table->timestamps();

            // Índices críticos para performance
            $table->index(['employee_id', 'company_id']);
            $table->index(['company_id', 'type']);
            $table->index('timestamp');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};