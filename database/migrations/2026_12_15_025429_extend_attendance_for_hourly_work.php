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
        Schema::create('work_types', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('requires_event')->default(false);
            $table->string('status', 20)->default('ACTIVE');
            $table->timestamps();
        });
        Schema::table('attendance_records', function (Blueprint $table): void {
            $table->foreignId('work_type_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('event_schedule_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('event_assignment_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('event_task_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('event_location_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('location_name')->nullable();
            $table->string('source', 30)->default('DIRECT');
            $table->string('status', 30)->default('OPEN');
            $table->json('warnings')->nullable();
            $table->unsignedBigInteger('open_employee_id')->storedAs('case when `ends_at` is null then `employee_id` else null end')->unique();
            $table->index(['employee_id', 'ends_at']);
        });
        Schema::create('attendance_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('attendance_record_id')->constrained()->restrictOnDelete();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->string('action', 20);
            $table->dateTime('recorded_at');
            $table->string('verification_method', 20)->default('FREE');
            $table->string('verification_result', 30)->default('VERIFIED');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('accuracy_meters', 10, 2)->nullable();
            $table->decimal('distance_meters', 12, 2)->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'recorded_at']);
        });
        Schema::create('attendance_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_id')->unique()->constrained()->restrictOnDelete();
            $table->string('method', 20)->default('FREE');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('radius_meters')->nullable();
            $table->unsignedInteger('max_accuracy_meters')->nullable();
            $table->unsignedInteger('long_duration_seconds')->nullable();
            $table->timestamps();
        });
        Schema::create('attendance_qr_codes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->foreignId('event_location_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->dateTime('expires_at');
            $table->dateTime('revoked_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::create('attendance_adjustments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('attendance_record_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('work_type_id')->constrained()->restrictOnDelete();
            $table->foreignId('event_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('event_schedule_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('type', 30);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('location_name')->nullable();
            $table->text('reason');
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('PENDING');
            $table->boolean('has_overlap')->default(false);
            $table->timestamps();
            $table->index(['employee_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_adjustments');
        Schema::dropIfExists('attendance_qr_codes');
        Schema::dropIfExists('attendance_settings');
        Schema::dropIfExists('attendance_logs');
        Schema::table('attendance_records', function (Blueprint $table): void {
            $table->dropUnique(['open_employee_id']);
            $table->dropIndex(['employee_id', 'ends_at']);
            foreach (['work_type_id', 'event_schedule_id', 'event_assignment_id', 'event_task_id', 'event_location_id'] as $column) {
                $table->dropConstrainedForeignId($column);
            }
            $table->dropColumn(['open_employee_id', 'location_name', 'source', 'status', 'warnings']);
        });
        Schema::dropIfExists('work_types');
    }
};
