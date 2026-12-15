<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouses', function (Blueprint $table): void {
            $table->string('contact_name')->nullable();
            $table->string('contact_phone', 40)->nullable();
            $table->string('contact_email')->nullable();
            $table->text('description')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('ACTIVE')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::create('warehouse_locations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('warehouse_locations')->restrictOnDelete();
            $table->string('code', 50);
            $table->string('name', 150);
            $table->string('location_type', 20);
            $table->string('purpose', 30)->default('STORAGE');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('status', 20)->default('ACTIVE');
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['warehouse_id', 'code']);
            $table->index(['warehouse_id', 'parent_id', 'status']);
        });

        Schema::create('warehouse_staff_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->string('responsibility', 20);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->string('status', 20)->default('ACTIVE');
            $table->text('notes')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['warehouse_id', 'status', 'ends_at']);
            $table->index(['employee_id', 'status', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouse_staff_assignments');
        Schema::dropIfExists('warehouse_locations');
        Schema::table('warehouses', function (Blueprint $table): void {
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);
            $table->dropColumn(['contact_name', 'contact_phone', 'contact_email', 'description', 'notes', 'status', 'created_by', 'updated_by']);
        });
    }
};
