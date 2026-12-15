<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payroll_calculations')) {
            Schema::create('payroll_calculations', function (Blueprint $table): void {
                $table->id();
                $table->uuid('run_id')->unique();
                $table->foreignId('employee_id')->constrained()->restrictOnDelete();
                $table->dateTime('period_starts_at');
                $table->dateTime('period_ends_at');
                $table->string('status', 20)->default('PROVISIONAL');
                $table->unsignedBigInteger('total_seconds')->default(0);
                $table->decimal('hourly_amount', 15, 2)->default(0);
                $table->decimal('bonus_amount', 15, 2)->nullable();
                $table->decimal('allowance_amount', 15, 2)->nullable();
                $table->decimal('total_amount', 15, 2)->default(0);
                $table->json('snapshot');
                $table->json('warnings')->nullable();
                $table->json('errors')->nullable();
                $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
                $table->foreignId('recalculated_from')->nullable()->constrained('payroll_calculations')->nullOnDelete();
                $table->timestamps();
                $table->index(['employee_id', 'period_starts_at', 'period_ends_at'], 'payroll_employee_period_idx');
                $table->index(['status', 'created_at']);
            });
        }

        if (! Schema::hasTable('payroll_calculation_items')) {
            Schema::create('payroll_calculation_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('payroll_calculation_id')->constrained()->cascadeOnDelete();
                $table->foreignId('attendance_record_id')->constrained()->restrictOnDelete();
                $table->dateTime('starts_at');
                $table->dateTime('ends_at');
                $table->unsignedInteger('duration_seconds');
                $table->decimal('base_rate', 15, 2);
                $table->string('rate_method', 20);
                $table->decimal('multiplier', 8, 4)->nullable();
                $table->decimal('effective_rate', 15, 2);
                $table->decimal('amount', 15, 2);
                $table->foreignId('pay_policy_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('pay_policy_version_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('employee_pay_rate_id')->nullable()->constrained()->nullOnDelete();
                $table->json('snapshot');
                $table->timestamps();
                $table->index(['payroll_calculation_id', 'starts_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_calculation_items');
        Schema::dropIfExists('payroll_calculations');
    }
};
