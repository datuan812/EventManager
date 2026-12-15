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
        Schema::table('event_schedules', function (Blueprint $table) {
            $table->unique(['id', 'event_id'], 'schedules_id_event_unique');
        });
        Schema::table('event_assignments', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('position_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('event_location_id')->nullable();
            $table->foreign(['event_location_id', 'event_id'], 'assignments_location_event_fk')->references(['id', 'event_id'])->on('event_locations')->restrictOnDelete();
            $table->string('role_name')->nullable();
            $table->string('status', 32)->default('ACTIVE');
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->text('notes')->nullable();
            $table->unique(['id', 'event_id'], 'assignments_id_event_unique');
            $table->index(['employee_id', 'status', 'starts_at'], 'assignments_employee_status_start_index');
        });
        Schema::create('schedule_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->foreignId('event_assignment_id');
            $table->foreignId('event_schedule_id');
            $table->foreign(['event_assignment_id', 'event_id'], 'schedule_assignment_parent_event_fk')->references(['id', 'event_id'])->on('event_assignments')->restrictOnDelete();
            $table->foreign(['event_schedule_id', 'event_id'], 'schedule_assignment_schedule_event_fk')->references(['id', 'event_id'])->on('event_schedules')->restrictOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('role_name')->nullable();
            $table->string('status', 32)->default('ACTIVE');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['event_assignment_id', 'event_schedule_id'], 'schedule_assignment_unique');
            $table->index(['event_schedule_id', 'status']);
        });
        Schema::table('event_tasks', function (Blueprint $table) {
            $table->foreignId('event_schedule_id')->nullable();
            $table->foreign(['event_schedule_id', 'event_id'], 'tasks_schedule_event_fk')->references(['id', 'event_id'])->on('event_schedules')->restrictOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('code', 80)->nullable()->unique();
            $table->string('priority', 32)->default('NORMAL');
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->index(['employee_id', 'status', 'due_at'], 'tasks_employee_status_due_index');
            $table->index(['event_id', 'status', 'due_at'], 'tasks_event_status_due_index');
        });
        Schema::create('event_task_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_task_id')->constrained('event_tasks')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('previous_status')->nullable();
            $table->string('status');
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['event_task_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        throw new LogicException('Không hỗ trợ rollback migration có thể chứa dữ liệu nghiệp vụ.');
    }
};
