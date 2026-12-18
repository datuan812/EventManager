<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Các index này đã được tạo trong migration create_payroll_calculation_tables,
        // chỉ thêm nếu còn thiếu để tránh lỗi "Duplicate key name".
        if (! Schema::hasIndex('payroll_calculations', 'payroll_employee_period_idx')) {
            Schema::table('payroll_calculations', function (Blueprint $table): void {
                $table->index(['employee_id', 'period_starts_at', 'period_ends_at'], 'payroll_employee_period_idx');
            });
        }

        if (! Schema::hasIndex('payroll_calculations', ['status', 'created_at'])
            && ! Schema::hasIndex('payroll_calculations', 'payroll_status_created_idx')) {
            Schema::table('payroll_calculations', function (Blueprint $table): void {
                $table->index(['status', 'created_at'], 'payroll_status_created_idx');
            });
        }
    }

    public function down(): void
    {
        // Index gốc thuộc migration create_payroll_calculation_tables nên không xoá ở đây.
        if (Schema::hasIndex('payroll_calculations', 'payroll_status_created_idx')) {
            Schema::table('payroll_calculations', function (Blueprint $table): void {
                $table->dropIndex('payroll_status_created_idx');
            });
        }
    }
};
