<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_records', function (Blueprint $table): void {
            $table->foreign('manager_confirmed_by', 'attendance_records_manager_actor_fk')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('hr_approved_by', 'attendance_records_hr_actor_fk')->references('id')->on('users')->restrictOnDelete();
        });
        Schema::table('attendance_adjustments', function (Blueprint $table): void {
            $table->foreign('manager_confirmed_by', 'attendance_adjustments_manager_actor_fk')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('hr_approved_by', 'attendance_adjustments_hr_actor_fk')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('attendance_adjustments', function (Blueprint $table): void {
            $table->dropForeign('attendance_adjustments_manager_actor_fk');
            $table->dropForeign('attendance_adjustments_hr_actor_fk');
        });
        Schema::table('attendance_records', function (Blueprint $table): void {
            $table->dropForeign('attendance_records_manager_actor_fk');
            $table->dropForeign('attendance_records_hr_actor_fk');
        });
    }
};
