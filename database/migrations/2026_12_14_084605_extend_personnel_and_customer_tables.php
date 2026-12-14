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
        Schema::table('departments', function (Blueprint $table) {
            $table->string('code', 80)->nullable()->unique();
            $table->string('status', 20)->default('ACTIVE');
        });
        Schema::table('positions', function (Blueprint $table) {
            $table->string('code', 80)->nullable()->unique();
            $table->string('status', 20)->default('ACTIVE');
        });
        Schema::table('employees', function (Blueprint $table) {
            $table->string('code', 80)->nullable()->unique();
            $table->string('avatar_path')->nullable();
            $table->string('gender', 32)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->date('started_at')->nullable();
            $table->date('ended_at')->nullable();
            $table->foreignId('manager_id')->nullable()->constrained('employees')->restrictOnDelete();
            $table->index(['status', 'employee_type']);
        });
        Schema::table('departments', function (Blueprint $table) {
            $table->foreignId('head_employee_id')->nullable()->constrained('employees')->restrictOnDelete();
        });
        Schema::table('customers', function (Blueprint $table) {
            $table->string('code', 80)->nullable()->unique();
            $table->string('type', 32)->nullable();
            $table->string('company_name')->nullable();
            $table->string('tax_number', 32)->nullable();
            $table->string('website')->nullable();
            $table->string('status', 20)->default('ACTIVE');
            $table->index(['status', 'type']);
        });
        Schema::create('customer_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('position')->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('email')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->string('status', 20)->default('ACTIVE');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('active_primary_customer_id')
                ->nullable()
                ->storedAs("case when is_primary = 1 and status = 'ACTIVE' then customer_id else null end")
                ->unique('customer_contacts_active_primary_unique');
            $table->timestamps();
            $table->index(['customer_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_contacts');
        Schema::table('customers', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropIndex(['status', 'type']);
            $table->dropColumn(['code', 'type', 'company_name', 'tax_number', 'website', 'status']);
        });
        Schema::table('departments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('head_employee_id');
            $table->dropUnique(['code']);
            $table->dropColumn(['code', 'status']);
        });
        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('manager_id');
            $table->dropUnique(['code']);
            $table->dropIndex(['status', 'employee_type']);
            $table->dropColumn(['code', 'avatar_path', 'gender', 'date_of_birth', 'email', 'address', 'notes', 'started_at', 'ended_at']);
        });
        Schema::table('positions', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn(['code', 'status']);
        });
    }
};
