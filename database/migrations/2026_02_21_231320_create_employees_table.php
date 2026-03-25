<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('shift_id')->nullable()->constrained('shifts')->nullOnDelete();
            $table->string('internal_id', 20);             // ID interno empresa
            $table->string('dni', 20);                     // Documento identidad
            $table->string('full_name');
            $table->string('area')->nullable();
            $table->string('position')->nullable();        // Cargo
            $table->string('email')->nullable();
            $table->string('phone', 20)->nullable();
            $table->boolean('active')->default(true);

            // QR
            $table->string('qr_token', 64)->unique();
            $table->text('qr_url')->nullable();
            $table->string('qr_image_path')->nullable();
            $table->timestamp('qr_generated_at')->nullable();
            $table->timestamp('qr_invalidated_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Índices
            $table->index('company_id');
            $table->index('qr_token');
            $table->index(['company_id', 'active']);
            $table->unique(['company_id', 'dni']);          // DNI único por empresa
            $table->unique(['company_id', 'internal_id']); // ID interno único por empresa
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};