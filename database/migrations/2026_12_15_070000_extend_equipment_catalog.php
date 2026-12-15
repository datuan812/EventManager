<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipment_categories', function (Blueprint $table): void {
            if (! Schema::hasColumn('equipment_categories', 'code')) {
                $table->string('code')->nullable()->unique();
            }
            if (! Schema::hasColumn('equipment_categories', 'description')) {
                $table->text('description')->nullable();
            }
            if (! Schema::hasColumn('equipment_categories', 'icon')) {
                $table->string('icon')->nullable();
            }
            if (! Schema::hasColumn('equipment_categories', 'sort_order')) {
                $table->unsignedInteger('sort_order')->default(0);
            }
            if (! Schema::hasColumn('equipment_categories', 'status')) {
                $table->string('status', 20)->default('ACTIVE');
            }
            if (! Schema::hasColumn('equipment_categories', 'created_by')) {
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('equipment_categories', 'updated_by')) {
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            }
        });
        if (! Schema::hasTable('equipment_units')) {
            Schema::create('equipment_units', function (Blueprint $table): void {
                $table->id();
                $table->string('code')->unique();
                $table->string('name');
                $table->string('symbol', 20);
                $table->text('description')->nullable();
                $table->boolean('allows_decimal')->default(false);
                $table->unsignedTinyInteger('quantity_precision')->default(0);
                $table->string('status', 20)->default('ACTIVE');
                $table->timestamps();
                $table->softDeletes();
                $table->index('status');
            });
        }
        Schema::table('equipment_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('equipment_items', 'brand')) {
                $table->string('brand')->nullable();
            }
            if (! Schema::hasColumn('equipment_items', 'model')) {
                $table->string('model')->nullable();
            }
            if (! Schema::hasColumn('equipment_items', 'short_description')) {
                $table->text('short_description')->nullable();
            }
            if (! Schema::hasColumn('equipment_items', 'detail_description')) {
                $table->longText('detail_description')->nullable();
            }
            if (! Schema::hasColumn('equipment_items', 'usage_type')) {
                $table->string('usage_type', 20)->default('REUSABLE');
            }
            if (! Schema::hasColumn('equipment_items', 'unit_id')) {
                $table->foreignId('unit_id')->nullable()->constrained('equipment_units')->nullOnDelete();
            }
            if (! Schema::hasColumn('equipment_items', 'minimum_stock')) {
                $table->decimal('minimum_stock', 18, 3)->default(0);
            }
            if (! Schema::hasColumn('equipment_items', 'turnover_minutes')) {
                $table->unsignedInteger('turnover_minutes')->default(0);
            }
            if (! Schema::hasColumn('equipment_items', 'status')) {
                $table->string('status', 20)->default('ACTIVE');
            }
            if (! Schema::hasColumn('equipment_items', 'image_path')) {
                $table->string('image_path')->nullable();
            }
            if (! Schema::hasColumn('equipment_items', 'created_by')) {
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('equipment_items', 'updated_by')) {
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            }
        });
        if (! Schema::hasTable('equipment_type_specifications')) {
            Schema::create('equipment_type_specifications', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('equipment_item_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->text('value');
                $table->string('unit')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
                $table->index(['equipment_item_id', 'sort_order']);
            });
        }
        if (! Schema::hasTable('equipment_kits')) {
            Schema::create('equipment_kits', function (Blueprint $table): void {
                $table->id();
                $table->string('code')->unique();
                $table->string('name');
                $table->text('description')->nullable();
                $table->string('image_path')->nullable();
                $table->string('status', 20)->default('ACTIVE');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
                $table->index('status');
            });
        }
        if (! Schema::hasTable('equipment_kit_components')) {
            Schema::create('equipment_kit_components', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('equipment_kit_id')->constrained()->cascadeOnDelete();
                $table->foreignId('equipment_item_id')->constrained()->restrictOnDelete();
                $table->decimal('quantity', 18, 3);
                $table->text('notes')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
                $table->unique(['equipment_kit_id', 'equipment_item_id'], 'kit_component_unique');
            });
        }
        if (Schema::hasTable('equipment_kit_components') && ! collect(Schema::getIndexes('equipment_kit_components'))->contains(fn (array $index): bool => $index['name'] === 'kit_component_unique')) {
            Schema::table('equipment_kit_components', function (Blueprint $table): void {
                $table->unique(['equipment_kit_id', 'equipment_item_id'], 'kit_component_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_kit_components');
        Schema::dropIfExists('equipment_kits');
        Schema::dropIfExists('equipment_type_specifications');
    }
};
