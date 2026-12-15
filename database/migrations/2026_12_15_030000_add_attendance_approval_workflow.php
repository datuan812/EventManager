<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendance_records', function (Blueprint $table): void {
            if (Schema::hasColumn('attendance_records', 'manager_confirmed_by')) {
                return;
            }
            $table->unsignedBigInteger('manager_confirmed_by')->nullable()->after('status');
            $table->dateTime('manager_confirmed_at')->nullable()->after('manager_confirmed_by');
            $table->text('manager_note')->nullable()->after('manager_confirmed_at');
            $table->unsignedBigInteger('hr_approved_by')->nullable()->after('manager_note');
            $table->dateTime('hr_approved_at')->nullable()->after('hr_approved_by');
            $table->text('hr_note')->nullable()->after('hr_approved_at');
            $table->text('correction_note')->nullable()->after('hr_note');
            $table->text('rejection_reason')->nullable()->after('correction_note');
            $table->unsignedInteger('approval_version')->default(0)->after('rejection_reason');
            $table->index(['status', 'manager_confirmed_by']);
            $table->index(['status', 'hr_approved_by']);
        });

        Schema::table('attendance_adjustments', function (Blueprint $table): void {
            if (Schema::hasColumn('attendance_adjustments', 'manager_confirmed_by')) {
                return;
            }
            $table->unsignedBigInteger('manager_confirmed_by')->nullable()->after('status');
            $table->dateTime('manager_confirmed_at')->nullable()->after('manager_confirmed_by');
            $table->text('manager_note')->nullable()->after('manager_confirmed_at');
            $table->unsignedBigInteger('hr_approved_by')->nullable()->after('manager_note');
            $table->dateTime('hr_approved_at')->nullable()->after('hr_approved_by');
            $table->text('hr_note')->nullable()->after('hr_approved_at');
            $table->text('correction_note')->nullable()->after('hr_note');
            $table->text('rejection_reason')->nullable()->after('correction_note');
            $table->json('original_snapshot')->nullable()->after('rejection_reason');
            $table->json('proposed_snapshot')->nullable()->after('original_snapshot');
            $table->dateTime('applied_at')->nullable()->after('proposed_snapshot');
            $table->index(['status', 'manager_confirmed_by']);
            $table->index(['status', 'hr_approved_by']);
        });

        if (Schema::hasTable('attendance_approval_histories')) {
            $indexes = collect(DB::select('SHOW INDEX FROM attendance_approval_histories'))->pluck('Key_name');
            Schema::table('attendance_approval_histories', function (Blueprint $table) use ($indexes): void {
                if (! $indexes->contains('approval_record_created_idx')) {
                    $table->index(['attendance_record_id', 'created_at'], 'approval_record_created_idx');
                }
                if (! $indexes->contains('approval_adjustment_created_idx')) {
                    $table->index(['attendance_adjustment_id', 'created_at'], 'approval_adjustment_created_idx');
                }
            });

            return;
        }

        Schema::create('attendance_approval_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('attendance_record_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('attendance_adjustment_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('action', 40);
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();
            $table->unsignedInteger('version')->default(0);
            $table->text('reason')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['attendance_record_id', 'created_at'], 'approval_record_created_idx');
            $table->index(['attendance_adjustment_id', 'created_at'], 'approval_adjustment_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_approval_histories');
        Schema::table('attendance_adjustments', function (Blueprint $table): void {
            $table->dropIndex(['status', 'manager_confirmed_by']);
            $table->dropIndex(['status', 'hr_approved_by']);
            $table->dropColumn(['manager_confirmed_by', 'manager_confirmed_at', 'manager_note', 'hr_approved_by', 'hr_approved_at', 'hr_note', 'correction_note', 'rejection_reason', 'original_snapshot', 'proposed_snapshot', 'applied_at']);
        });
        Schema::table('attendance_records', function (Blueprint $table): void {
            $table->dropIndex(['status', 'manager_confirmed_by']);
            $table->dropIndex(['status', 'hr_approved_by']);
            $table->dropColumn(['manager_confirmed_by', 'manager_confirmed_at', 'manager_note', 'hr_approved_by', 'hr_approved_at', 'hr_note', 'correction_note', 'rejection_reason', 'approval_version']);
        });
    }
};
