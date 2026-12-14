<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('equipment_categories')->restrictOnDelete();
            $table->string('name');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('equipment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_category_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('tracking_type');
            $table->string('unit')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('address')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('equipment_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('serial_number')->unique();
            $table->string('status')->nullable();
            $table->string('condition')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('stock_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->foreignId('equipment_item_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 3)->default(0);
            $table->timestamps();
            $table->unique(['warehouse_id', 'equipment_item_id']);
        });
        Schema::create('stock_documents', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->string('type');
            $table->string('status')->nullable();
            $table->foreignId('source_warehouse_id')->nullable()->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('destination_warehouse_id')->nullable()->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('occurred_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        Schema::create('stock_document_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_document_id')->constrained()->restrictOnDelete();
            $table->foreignId('equipment_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('equipment_asset_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 3);
            $table->timestamps();
        });
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_document_item_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->foreignId('equipment_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('equipment_asset_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('quantity_change', 18, 3);
            $table->dateTime('occurred_at');
            $table->timestamps();
            $table->index(['warehouse_id', 'equipment_item_id', 'occurred_at'], 'stock_movements_lookup_index');
        });
        Schema::create('event_equipment_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('status')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        Schema::create('event_equipment_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_equipment_request_id')->constrained()->restrictOnDelete();
            $table->foreignId('equipment_item_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 3);
            $table->timestamps();
        });
        Schema::create('equipment_handovers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->foreignId('event_equipment_request_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('handed_over_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('employees')->restrictOnDelete();
            $table->dateTime('handed_over_at')->nullable();
            $table->string('status')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        Schema::create('equipment_handover_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_handover_id')->constrained()->restrictOnDelete();
            $table->foreignId('equipment_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('equipment_asset_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 3);
            $table->timestamps();
        });
        Schema::create('equipment_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_handover_id')->constrained()->restrictOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('returned_at');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        Schema::create('equipment_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_return_id')->constrained()->restrictOnDelete();
            $table->foreignId('equipment_handover_item_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 3);
            $table->string('condition')->nullable();
            $table->timestamps();
        });
        Schema::create('equipment_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('inspected_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('inspected_at');
            $table->string('phase')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        Schema::create('equipment_inspection_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_inspection_id')->constrained()->restrictOnDelete();
            $table->foreignId('equipment_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('equipment_asset_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('quantity', 18, 3);
            $table->string('condition')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        Schema::create('equipment_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('equipment_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('equipment_asset_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('reported_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('type');
            $table->string('status')->nullable();
            $table->decimal('quantity', 18, 3);
            $table->dateTime('occurred_at')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('equipment_rentals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('event_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('number')->unique();
            $table->string('status')->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('due_at')->nullable();
            $table->dateTime('returned_at')->nullable();
            $table->decimal('total_cost', 18, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        Schema::create('equipment_rental_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_rental_id')->constrained()->restrictOnDelete();
            $table->foreignId('equipment_item_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('description');
            $table->decimal('quantity', 18, 3);
            $table->decimal('cost', 18, 2)->nullable();
            $table->timestamps();
        });
        Schema::create('company_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('value')->nullable();
            $table->timestamps();
        });
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('value')->nullable();
            $table->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('action');
            $table->nullableMorphs('subject');
            $table->json('changes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'system_settings', 'company_settings', 'equipment_rental_items', 'equipment_rentals', 'suppliers', 'equipment_incidents', 'equipment_inspection_items', 'equipment_inspections', 'equipment_return_items', 'equipment_returns', 'equipment_handover_items', 'equipment_handovers', 'event_equipment_request_items', 'event_equipment_requests', 'stock_movements', 'stock_document_items', 'stock_documents', 'stock_balances', 'equipment_assets', 'warehouses', 'equipment_items', 'equipment_categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
