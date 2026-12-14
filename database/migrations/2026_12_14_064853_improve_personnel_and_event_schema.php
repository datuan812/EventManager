<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('contact_name')->nullable();
            $table->text('address')->nullable();
        });
        Schema::table('venues', function (Blueprint $table) {
            $table->text('address')->nullable();
            $table->string('contact_name')->nullable();
            $table->string('phone')->nullable();
        });
        Schema::table('event_locations', function (Blueprint $table) {
            $table->unique(['id', 'event_id'], 'event_locations_id_event_unique');
        });
        Schema::table('event_schedules', function (Blueprint $table) {
            $table->foreign(['event_location_id', 'event_id'], 'schedules_location_event_foreign')
                ->references(['id', 'event_id'])->on('event_locations')->restrictOnDelete();
            $table->index(['event_id', 'starts_at']);
        });
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->index(['employee_id', 'starts_at']);
        });
        Schema::table('events', function (Blueprint $table) {
            $table->index(['starts_at', 'ends_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('event_schedules', function (Blueprint $table) {
            $table->dropForeign('schedules_location_event_foreign');
            $table->dropIndex(['event_id', 'starts_at']);
        });
        Schema::table('event_locations', function (Blueprint $table) {
            $table->dropUnique('event_locations_id_event_unique');
        });
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->dropIndex(['employee_id', 'starts_at']);
        });
        Schema::table('events', function (Blueprint $table) {
            $table->dropIndex(['starts_at', 'ends_at']);
        });
        Schema::table('venues', function (Blueprint $table) {
            $table->dropColumn(['address', 'contact_name', 'phone']);
        });
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['email', 'phone', 'contact_name', 'address']);
        });
    }
};
