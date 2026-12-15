<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('employee_pay_rates')) {
            Schema::create('employee_pay_rates', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('employee_id')->constrained()->restrictOnDelete();
                $table->decimal('hourly_rate', 15, 2);
                $table->string('currency', 3)->default('VND');
                $table->date('effective_from');
                $table->date('effective_to')->nullable();
                $table->string('status', 20)->default('ACTIVE');
                $table->string('reason')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['employee_id', 'effective_from', 'effective_to']);
            });
        }

        if (! Schema::hasTable('pay_policies')) {
            Schema::create('pay_policies', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name');
                $table->text('description')->nullable();
                $table->string('scope_type', 20)->default('COMPANY');
                $table->unsignedBigInteger('scope_id')->nullable();
                $table->unsignedInteger('priority')->default(0);
                $table->string('status', 20)->default('DRAFT');
                $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
                $table->timestamps();
                $table->index(['scope_type', 'scope_id', 'priority']);
            });
        }

        if (! Schema::hasTable('pay_policy_versions')) {
            Schema::create('pay_policy_versions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('pay_policy_id')->constrained()->restrictOnDelete();
                $table->unsignedInteger('version');
                $table->string('status', 20)->default('DRAFT');
                $table->date('effective_from');
                $table->date('effective_to')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('confirmed_at')->nullable();
                $table->timestamps();
                $table->unique(['pay_policy_id', 'version']);
                $table->index(['status', 'effective_from', 'effective_to']);
            });
        }

        if (! Schema::hasTable('pay_policy_time_bands')) {
            Schema::create('pay_policy_time_bands', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('pay_policy_version_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->time('starts_at');
                $table->time('ends_at');
                $table->string('rate_method', 20);
                $table->decimal('fixed_rate', 15, 2)->nullable();
                $table->decimal('multiplier', 8, 4)->nullable();
                $table->string('day_type', 30)->default('WORKING_DAY');
                $table->unsignedInteger('sort_order')->default(0);
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->index(['pay_policy_version_id', 'sort_order']);
            });
        }

        if (! Schema::hasTable('pay_policy_assignments')) {
            Schema::create('pay_policy_assignments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('pay_policy_version_id')->constrained()->restrictOnDelete();
                $table->foreignId('employee_id')->nullable()->constrained()->restrictOnDelete();
                $table->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
                $table->foreignId('position_id')->nullable()->constrained()->restrictOnDelete();
                $table->unsignedInteger('priority')->default(0);
                $table->date('effective_from');
                $table->date('effective_to')->nullable();
                $table->string('status', 20)->default('ACTIVE');
                $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
                $table->timestamps();
                $table->index(['employee_id', 'department_id', 'position_id', 'effective_from'], 'pay_assignment_scope_idx');
            });
        }

        if (! Schema::hasTable('work_calendars')) {
            Schema::create('work_calendars', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name');
                $table->unsignedSmallInteger('year');
                $table->string('status', 20)->default('DRAFT');
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('work_calendar_days')) {
            Schema::create('work_calendar_days', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('work_calendar_id')->constrained()->cascadeOnDelete();
                $table->date('calendar_date');
                $table->string('day_type', 30);
                $table->string('holiday_name')->nullable();
                $table->boolean('is_paid')->default(false);
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->unique(['work_calendar_id', 'calendar_date']);
            });
        }

        if (! Schema::hasTable('overtime_policies')) {
            Schema::create('overtime_policies', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name');
                $table->string('status', 20)->default('DRAFT');
                $table->date('effective_from');
                $table->date('effective_to')->nullable();
                $table->decimal('workday_multiplier', 8, 4)->nullable();
                $table->decimal('weekly_off_multiplier', 8, 4)->nullable();
                $table->decimal('holiday_multiplier', 8, 4)->nullable();
                $table->time('night_starts_at')->nullable();
                $table->time('night_ends_at')->nullable();
                $table->decimal('night_addition', 15, 2)->nullable();
                $table->decimal('night_overtime_addition', 15, 2)->nullable();
                $table->boolean('requires_confirmation')->default(true);
                $table->text('legal_basis')->nullable();
                $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
                $table->timestamps();
                $table->index(['status', 'effective_from', 'effective_to']);
            });
        }

        foreach (['bonus_policies' => 'bonus', 'allowance_policies' => 'allowance'] as $tableName => $type) {
            if (! Schema::hasTable($tableName)) {
                Schema::create($tableName, function (Blueprint $table): void {
                    $table->id();
                    $table->string('code', 50)->unique();
                    $table->string('name');
                    $table->string('status', 20)->default('DRAFT');
                    $table->string('calculation_type', 30)->default('FIXED');
                    $table->decimal('amount', 15, 2)->nullable();
                    $table->decimal('rate', 8, 4)->nullable();
                    $table->json('rules')->nullable();
                    $table->date('effective_from')->nullable();
                    $table->date('effective_to')->nullable();
                    $table->text('notes')->nullable();
                    $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
                    $table->timestamps();
                    $table->index(['status', 'effective_from', 'effective_to']);
                });
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('allowance_policies');
        Schema::dropIfExists('bonus_policies');
        Schema::dropIfExists('overtime_policies');
        Schema::dropIfExists('work_calendar_days');
        Schema::dropIfExists('work_calendars');
        Schema::dropIfExists('pay_policy_assignments');
        Schema::dropIfExists('pay_policy_time_bands');
        Schema::dropIfExists('pay_policy_versions');
        Schema::dropIfExists('pay_policies');
        Schema::dropIfExists('employee_pay_rates');
    }
};
