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
        Schema::table('venues', function (Blueprint $table) {
            $table->string('code', 80)->nullable()->unique();
            $table->unsignedInteger('capacity')->nullable();
            $table->string('status', 32)->default('ACTIVE')->index();
        });
        Schema::table('events', function (Blueprint $table) {
            $table->string('code', 80)->nullable()->unique();
            $table->string('type', 80)->nullable()->index();
            $table->foreignId('customer_contact_id')->nullable()->constrained('customer_contacts')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('notes')->nullable();
        });
        Schema::table('event_schedules', function (Blueprint $table) {
            $table->string('type', 80)->nullable();
            $table->string('status', 32)->default('ACTIVE');
            $table->text('description')->nullable();
            $table->text('notes')->nullable();
        });
        Schema::table('event_status_history', function (Blueprint $table) {
            $table->string('previous_status')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('event_status_history', function (Blueprint $table) {
            $table->dropColumn('previous_status');
        });
        Schema::table('event_schedules', function (Blueprint $table) {
            $table->dropColumn(['type', 'status', 'description', 'notes']);
        });
        Schema::table('events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_contact_id');
            $table->dropConstrainedForeignId('created_by');
            $table->dropUnique(['code']);
            $table->dropIndex(['type']);
            $table->dropColumn(['code', 'type', 'notes']);
        });
        Schema::table('venues', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropIndex(['status']);
            $table->dropColumn(['code', 'capacity', 'status']);
        });
    }
};
