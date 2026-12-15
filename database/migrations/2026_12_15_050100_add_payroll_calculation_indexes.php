<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_calculations', function (Blueprint $table): void {
            $table->index(['employee_id', 'period_starts_at', 'period_ends_at'], 'payroll_employee_period_idx');
            $table->index(['status', 'created_at'], 'payroll_status_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('payroll_calculations', function (Blueprint $table): void {
            $table->dropIndex('payroll_employee_period_idx');
            $table->dropIndex('payroll_status_created_idx');
        });
    }
};
