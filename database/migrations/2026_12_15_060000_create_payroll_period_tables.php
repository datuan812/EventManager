<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payroll_periods')) {
            Schema::create('payroll_periods', function (Blueprint $table): void {
                $table->id();
                $table->string('code')->unique();
                $table->string('name');
                $table->unsignedSmallInteger('year');
                $table->unsignedTinyInteger('month');
                $table->dateTime('starts_at');
                $table->dateTime('ends_at');
                $table->string('status', 20)->default('OPEN');
                $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
                $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('confirmed_at')->nullable();
                $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('locked_at')->nullable();
                $table->unsignedInteger('version')->default(1);
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->unique(['year', 'month']);
                $table->index(['status', 'starts_at']);
            });
        }
        if (! Schema::hasTable('payroll_period_records')) {
            Schema::create('payroll_period_records', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('payroll_period_id')->constrained()->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained()->restrictOnDelete();
                $table->foreignId('payroll_calculation_id')->nullable()->constrained()->nullOnDelete();
                $table->string('status', 20)->default('PENDING');
                $table->unsignedBigInteger('approved_seconds')->default(0);
                $table->unsignedBigInteger('calculated_seconds')->default(0);
                $table->decimal('hourly_amount', 15, 2)->nullable();
                $table->decimal('bonus_amount', 15, 2)->nullable();
                $table->decimal('allowance_amount', 15, 2)->nullable();
                $table->decimal('total_amount', 15, 2)->nullable();
                $table->string('payment_status', 20)->default('UNPAID');
                $table->json('snapshot')->nullable();
                $table->timestamps();
                $table->unique(['payroll_period_id', 'employee_id']);
                $table->index(['payroll_period_id', 'status']);
            });
        }
        if (! Schema::hasTable('payroll_adjustments')) {
            Schema::create('payroll_adjustments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('payroll_period_id')->constrained()->restrictOnDelete();
                $table->foreignId('employee_id')->constrained()->restrictOnDelete();
                $table->foreignId('source_attendance_record_id')->nullable()->constrained('attendance_records')->nullOnDelete();
                $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status', 20)->default('PENDING');
                $table->decimal('amount', 15, 2)->nullable();
                $table->text('reason');
                $table->json('before_snapshot')->nullable();
                $table->json('proposed_snapshot')->nullable();
                $table->text('approval_note')->nullable();
                $table->dateTime('approved_at')->nullable();
                $table->timestamps();
                $table->index(['payroll_period_id', 'status']);
            });
        }
        if (! Schema::hasTable('payroll_payments')) {
            Schema::create('payroll_payments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('payroll_period_id')->constrained()->restrictOnDelete();
                $table->foreignId('employee_id')->constrained()->restrictOnDelete();
                $table->decimal('amount', 15, 2);
                $table->date('paid_on');
                $table->string('method', 30);
                $table->string('reference')->nullable();
                $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->index(['payroll_period_id', 'employee_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_payments');
        Schema::dropIfExists('payroll_adjustments');
        Schema::dropIfExists('payroll_period_records');
        Schema::dropIfExists('payroll_periods');
    }
};
