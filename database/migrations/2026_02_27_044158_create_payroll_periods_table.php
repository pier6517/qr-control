<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->enum('period_type', ['biweekly', 'monthly', 'weekly'])->default('biweekly');

            // Horas
            $table->decimal('ordinary_hours', 8, 2)->default(0);
            $table->decimal('extra_day_hours', 8, 2)->default(0);
            $table->decimal('extra_night_hours', 8, 2)->default(0);
            $table->decimal('night_hours', 8, 2)->default(0);
            $table->decimal('sunday_hours', 8, 2)->default(0);
            $table->decimal('extra_sunday_hours', 8, 2)->default(0);

            // Valores en pesos
            $table->decimal('base_salary', 12, 2)->default(0);
            $table->decimal('ordinary_value', 12, 2)->default(0);
            $table->decimal('extra_day_value', 12, 2)->default(0);
            $table->decimal('extra_night_value', 12, 2)->default(0);
            $table->decimal('night_value', 12, 2)->default(0);
            $table->decimal('sunday_value', 12, 2)->default(0);
            $table->decimal('extra_sunday_value', 12, 2)->default(0);
            $table->decimal('total_value', 12, 2)->default(0);

            $table->enum('status', ['draft', 'approved', 'paid'])->default('draft');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_periods');
    }
};