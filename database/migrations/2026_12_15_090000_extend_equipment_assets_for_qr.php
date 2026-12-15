<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipment_assets', function (Blueprint $table): void {
            $table->string('asset_code', 80)->nullable()->unique();
            $table->string('manufacturer_serial', 150)->nullable();
            $table->string('display_name', 150)->nullable();
            $table->string('ownership_type', 20)->default('OWNED')->index();
            $table->string('condition_status', 30)->default('GOOD')->index();
            $table->string('lifecycle_status', 30)->default('REGISTERED')->index();
            $table->date('purchased_at')->nullable();
            $table->decimal('purchase_price', 18, 2)->nullable();
            $table->decimal('asset_value', 18, 2)->nullable();
            $table->date('warranty_starts_at')->nullable();
            $table->date('warranty_ends_at')->nullable();
            $table->string('source_name', 150)->nullable();
            $table->text('notes')->nullable();
            $table->string('image_path')->nullable();
            $table->string('qr_identifier', 100)->nullable()->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['equipment_item_id', 'lifecycle_status']);
        });
    }

    public function down(): void
    {
        Schema::table('equipment_assets', function (Blueprint $table): void {
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);
            $table->dropColumn(['asset_code', 'manufacturer_serial', 'display_name', 'ownership_type', 'condition_status', 'lifecycle_status', 'purchased_at', 'purchase_price', 'asset_value', 'warranty_starts_at', 'warranty_ends_at', 'source_name', 'image_path', 'qr_identifier', 'created_by', 'updated_by']);
        });
    }
};
