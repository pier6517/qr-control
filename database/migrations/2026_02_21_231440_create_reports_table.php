<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('report_date');
            $table->enum('type', ['daily', 'range', 'employee', 'area']);
            $table->string('excel_path')->nullable();
            $table->string('pdf_path')->nullable();
            $table->timestamp('sent_at')->nullable();       // Cuándo se envió por email
            $table->json('filters')->nullable();            // Filtros usados al generar
            $table->timestamps();

            $table->index(['company_id', 'report_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};