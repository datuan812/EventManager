<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\EquipmentCategory;
use App\Models\EquipmentItem;
use App\Models\EquipmentKit;
use App\Models\EquipmentUnit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class EquipmentCatalogController extends Controller
{
    public function categories(Request $request): JsonResponse
    {
        $this->authorize($request, 'equipment-categories.view');
        $categories = EquipmentCategory::withCount('items')->orderBy('sort_order')->orderBy('name')->get();
        $byParent = $categories->groupBy('parent_id');
        $build = function ($parentId) use (&$build, $byParent) {
            return $byParent->get($parentId, collect())->map(function (EquipmentCategory $category) use (&$build) {
                $category->setRelation('children', $build($category->id));

                return $category;
            })->values();
        };

        return response()->json($build(null));
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $this->authorize($request, 'equipment-categories.create');
        $data = $request->validate(['code' => ['nullable', 'string', 'max:50', 'unique:equipment_categories,code'], 'name' => ['required', 'string', 'max:150'], 'parent_id' => ['nullable', 'integer', 'exists:equipment_categories,id'], 'description' => ['nullable', 'string', 'max:2000'], 'icon' => ['nullable', 'string', 'max:80'], 'sort_order' => ['nullable', 'integer', 'min:0']]);
        $this->assertParent($data['parent_id'] ?? null);
        $category = EquipmentCategory::create($data + ['code' => $data['code'] ?? $this->code('CAT'), 'created_by' => $request->user()->id, 'status' => 'ACTIVE']);
        $this->audit($request, 'equipment.category_created', $category, null, $category->toArray());

        return response()->json($category, 201);
    }

    public function updateCategory(Request $request, EquipmentCategory $category): JsonResponse
    {
        $this->authorize($request, 'equipment-categories.update');
        $data = $request->validate(['code' => ['sometimes', 'string', 'max:50', 'unique:equipment_categories,code,'.$category->id], 'name' => ['sometimes', 'string', 'max:150'], 'parent_id' => ['nullable', 'integer', 'exists:equipment_categories,id'], 'description' => ['nullable', 'string', 'max:2000'], 'icon' => ['nullable', 'string', 'max:80'], 'sort_order' => ['nullable', 'integer', 'min:0']]);
        $this->assertParent($data['parent_id'] ?? $category->parent_id, $category);
        $before = $category->toArray();
        $category->update($data + ['updated_by' => $request->user()->id]);
        $this->audit($request, 'equipment.category_updated', $category, $before, $category->toArray());

        return response()->json($category);
    }

    public function categoryStatus(Request $request, EquipmentCategory $category): JsonResponse
    {
        $this->authorize($request, 'equipment-categories.status');
        $data = $request->validate(['status' => ['required', 'in:ACTIVE,INACTIVE']]);
        $before = $category->toArray();
        $category->update($data + ['updated_by' => $request->user()->id]);
        $this->audit($request, 'equipment.category_status_changed', $category, $before, $category->toArray());

        return response()->json($category);
    }

    public function units(Request $request): JsonResponse
    {
        $this->authorize($request, 'equipment-units.view');

        return response()->json(EquipmentUnit::withCount('equipmentTypes')->orderBy('name')->paginate(30));
    }

    public function storeUnit(Request $request): JsonResponse
    {
        $this->authorize($request, 'equipment-units.create');
        $data = $request->validate(['code' => ['nullable', 'string', 'max:30', 'unique:equipment_units,code'], 'name' => ['required', 'string', 'max:100'], 'symbol' => ['required', 'string', 'max:20'], 'description' => ['nullable', 'string', 'max:1000'], 'allows_decimal' => ['boolean'], 'quantity_precision' => ['required', 'integer', 'between:0,6']]);
        if (! ($data['allows_decimal'] ?? false) && $data['quantity_precision'] !== 0) {
            abort(422, 'Đơn vị không cho số thập phân phải có độ chính xác bằng 0.');
        } $unit = EquipmentUnit::create($data + ['code' => $data['code'] ?? $this->code('UOM'), 'status' => 'ACTIVE']);
        $this->audit($request, 'equipment.unit_created', $unit, null, $unit->toArray());

        return response()->json($unit, 201);
    }

    public function updateUnit(Request $request, EquipmentUnit $unit): JsonResponse
    {
        $this->authorize($request, 'equipment-units.update');
        $data = $request->validate(['code' => ['sometimes', 'string', 'max:30', 'unique:equipment_units,code,'.$unit->id], 'name' => ['sometimes', 'string', 'max:100'], 'symbol' => ['sometimes', 'string', 'max:20'], 'description' => ['nullable', 'string', 'max:1000'], 'allows_decimal' => ['boolean'], 'quantity_precision' => ['integer', 'between:0,6']]);
        if (array_key_exists('allows_decimal', $data) && ! $data['allows_decimal'] && ($data['quantity_precision'] ?? $unit->quantity_precision) !== 0 && $unit->equipmentTypes()->exists()) {
            abort(422, 'Không thể giảm độ chính xác khi đơn vị đã được sử dụng.');
        } $before = $unit->toArray();
        $unit->update($data);
        $this->audit($request, 'equipment.unit_updated', $unit, $before, $unit->toArray());

        return response()->json($unit);
    }

    public function unitStatus(Request $request, EquipmentUnit $unit): JsonResponse
    {
        $this->authorize($request, 'equipment-units.status');
        $data = $request->validate(['status' => ['required', 'in:ACTIVE,INACTIVE']]);
        $before = $unit->toArray();
        $unit->update($data);
        $this->audit($request, 'equipment.unit_status_changed', $unit, $before, $unit->toArray());

        return response()->json($unit);
    }

    public function types(Request $request): JsonResponse
    {
        $this->authorize($request, 'equipment-types.view');
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'category_id' => ['nullable', 'integer'], 'tracking_type' => ['nullable', 'in:SERIAL,QUANTITY'], 'usage_type' => ['nullable', 'in:REUSABLE,CONSUMABLE'], 'status' => ['nullable', 'in:ACTIVE,INACTIVE'], 'sort' => ['nullable', 'in:name,code,created_at'], 'direction' => ['nullable', 'in:asc,desc']]);
        $query = EquipmentItem::with(['category:id,name,code', 'unitOfMeasure:id,name,symbol,allows_decimal'])->withCount('specifications')->when($data['search'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q->where('code', 'like', "%{$v}%")->orWhere('name', 'like', "%{$v}%")->orWhere('brand', 'like', "%{$v}%")->orWhere('model', 'like', "%{$v}%")))->when($data['category_id'] ?? null, fn ($q, $v) => $q->where('equipment_category_id', $v))->when($data['tracking_type'] ?? null, fn ($q, $v) => $q->where('tracking_type', $v))->when($data['usage_type'] ?? null, fn ($q, $v) => $q->where('usage_type', $v))->when($data['status'] ?? null, fn ($q, $v) => $q->where('status', $v));

        return response()->json($query->orderBy($data['sort'] ?? 'name', $data['direction'] ?? 'asc')->paginate(20));
    }

    public function showType(Request $request, EquipmentItem $type): JsonResponse
    {
        $this->authorize($request, 'equipment-types.view-detail');

        return response()->json($type->load(['category', 'unitOfMeasure', 'specifications', 'kits']));
    }

    public function storeType(Request $request): JsonResponse
    {
        $this->authorize($request, 'equipment-types.create');
        $data = $this->typeData($request);
        $type = DB::transaction(function () use ($request, $data): EquipmentItem {
            $type = EquipmentItem::create($this->typeFields($data) + ['code' => $data['code'] ?: $this->code('EQ'), 'created_by' => $request->user()->id]);
            $this->syncSpecs($type, $data['specifications'] ?? []);
            $this->audit($request, 'equipment.type_created', $type, null, $type->fresh()->toArray());

            return $type->load('specifications');
        });

        return response()->json($type, 201);
    }

    public function updateType(Request $request, EquipmentItem $type): JsonResponse
    {
        $this->authorize($request, 'equipment-types.update');
        $data = $this->typeData($request, $type);
        $before = $type->load('specifications')->toArray();
        DB::transaction(function () use ($request, $type, $data): void {
            $type->update($this->typeFields($data) + ['updated_by' => $request->user()->id]);
            if (array_key_exists('specifications', $data)) {
                $this->syncSpecs($type, $data['specifications']);
            }
        });
        $this->audit($request, 'equipment.type_updated', $type, $before, $type->fresh()->load('specifications')->toArray());

        return response()->json($type->fresh()->load('specifications'));
    }

    public function typeStatus(Request $request, EquipmentItem $type): JsonResponse
    {
        $this->authorize($request, 'equipment-types.status');
        $data = $request->validate(['status' => ['required', 'in:ACTIVE,INACTIVE']]);
        $before = $type->toArray();
        $type->update($data + ['updated_by' => $request->user()->id]);
        $this->audit($request, 'equipment.type_status_changed', $type, $before, $type->toArray());

        return response()->json($type);
    }

    public function typeImage(Request $request, EquipmentItem $type): JsonResponse
    {
        $this->authorize($request, 'equipment-types.update');
        $data = $request->validate(['image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);
        $before = $type->image_path;
        $path = $data['image']->store('equipment/types', 'public');
        $type->update(['image_path' => $path, 'updated_by' => $request->user()->id]);
        $this->audit($request, 'equipment.type_image_changed', $type, ['image_path' => $before], ['image_path' => $path]);

        return response()->json($type);
    }

    public function deleteTypeImage(Request $request, EquipmentItem $type): JsonResponse
    {
        $this->authorize($request, 'equipment-types.update');
        $before = $type->image_path;
        if ($before) {
            Storage::disk('public')->delete($before);
        }
        $type->update(['image_path' => null, 'updated_by' => $request->user()->id]);
        $this->audit($request, 'equipment.type_image_deleted', $type, ['image_path' => $before], ['image_path' => null]);

        return response()->json($type);
    }

    public function kits(Request $request): JsonResponse
    {
        $this->authorize($request, 'equipment-kits.view');

        return response()->json(EquipmentKit::withCount('components')->with('components.equipmentType:id,code,name,tracking_type,unit')->orderBy('name')->paginate(20));
    }

    public function showKit(Request $request, EquipmentKit $kit): JsonResponse
    {
        $this->authorize($request, 'equipment-kits.view-detail');

        return response()->json($kit->load('components.equipmentType.unitOfMeasure'));
    }

    public function storeKit(Request $request): JsonResponse
    {
        $this->authorize($request, 'equipment-kits.create');
        $data = $this->kitData($request);
        $kit = DB::transaction(function () use ($request, $data): EquipmentKit {
            $kit = EquipmentKit::create(['code' => $data['code'] ?: $this->code('KIT'), 'name' => $data['name'], 'description' => $data['description'] ?? null, 'status' => 'ACTIVE', 'created_by' => $request->user()->id]);
            $this->syncComponents($kit, $data['components']);
            $this->audit($request, 'equipment.kit_created', $kit, null, $kit->fresh()->load('components')->toArray());

            return $kit;
        });

        return response()->json($kit->load('components.equipmentType'), 201);
    }

    public function updateKit(Request $request, EquipmentKit $kit): JsonResponse
    {
        $this->authorize($request, 'equipment-kits.update');
        $data = $this->kitData($request, $kit);
        $before = $kit->load('components')->toArray();
        DB::transaction(function () use ($request, $kit, $data): void {
            $kit->update(['code' => $data['code'] ?? $kit->code, 'name' => $data['name'] ?? $kit->name, 'description' => $data['description'] ?? null, 'updated_by' => $request->user()->id]);
            if (array_key_exists('components', $data)) {
                $this->syncComponents($kit, $data['components']);
            }
        });
        $this->audit($request, 'equipment.kit_updated', $kit, $before, $kit->fresh()->load('components')->toArray());

        return response()->json($kit->fresh()->load('components.equipmentType'));
    }

    public function kitStatus(Request $request, EquipmentKit $kit): JsonResponse
    {
        $this->authorize($request, 'equipment-kits.status');
        $data = $request->validate(['status' => ['required', 'in:ACTIVE,INACTIVE']]);
        $before = $kit->toArray();
        $kit->update($data + ['updated_by' => $request->user()->id]);
        $this->audit($request, 'equipment.kit_status_changed', $kit, $before, $kit->toArray());

        return response()->json($kit);
    }

    private function authorize(Request $request, string $permission): void
    {
        abort_unless($request->user()->hasPermissionScope($permission, 'ALL'), 403);
    }

    private function typeData(Request $request, ?EquipmentItem $type = null): array
    {
        $data = $request->validate(['code' => ['nullable', 'string', 'max:50', 'unique:equipment_items,code'.($type ? ','.$type->id : '')], 'name' => ['required', 'string', 'max:150'], 'equipment_category_id' => ['nullable', 'integer', 'exists:equipment_categories,id'], 'unit_id' => ['required', 'integer', 'exists:equipment_units,id'], 'brand' => ['nullable', 'string', 'max:100'], 'model' => ['nullable', 'string', 'max:100'], 'tracking_type' => ['required', 'in:SERIAL,QUANTITY'], 'usage_type' => ['required', 'in:REUSABLE,CONSUMABLE'], 'short_description' => ['nullable', 'string', 'max:1000'], 'detail_description' => ['nullable', 'string', 'max:10000'], 'minimum_stock' => ['numeric', 'min:0'], 'turnover_minutes' => ['integer', 'min:0'], 'specifications' => ['nullable', 'array', 'max:30'], 'specifications.*.name' => ['required', 'string', 'max:100'], 'specifications.*.value' => ['required', 'string', 'max:500'], 'specifications.*.unit' => ['nullable', 'string', 'max:30'], 'specifications.*.sort_order' => ['nullable', 'integer', 'min:0']]);
        $unit = EquipmentUnit::findOrFail($data['unit_id']);
        $category = $data['equipment_category_id'] ? EquipmentCategory::findOrFail($data['equipment_category_id']) : null;
        abort_unless($unit->status === 'ACTIVE', 422, 'Đơn vị đang không hoạt động.');
        abort_if($category && $category->status !== 'ACTIVE', 422, 'Danh mục đang không hoạt động.');
        abort_if($data['tracking_type'] === 'SERIAL' && $unit->allows_decimal, 422, 'Thiết bị SERIAL phải dùng đơn vị số nguyên.');

        return $data;
    }

    private function typeFields(array $data): array
    {
        return collect($data)->only(['code', 'name', 'equipment_category_id', 'unit_id', 'brand', 'model', 'tracking_type', 'usage_type', 'short_description', 'detail_description', 'minimum_stock', 'turnover_minutes'])->all();
    }

    private function kitData(Request $request, ?EquipmentKit $kit = null): array
    {
        $data = $request->validate(['code' => ['nullable', 'string', 'max:50', 'unique:equipment_kits,code'.($kit ? ','.$kit->id : '')], 'name' => ['required', 'string', 'max:150'], 'description' => ['nullable', 'string', 'max:3000'], 'components' => ['required', 'array', 'min:1', 'max:100'], 'components.*.equipment_item_id' => ['required', 'integer', 'distinct', 'exists:equipment_items,id'], 'components.*.quantity' => ['required', 'numeric', 'gt:0'], 'components.*.notes' => ['nullable', 'string', 'max:500'], 'components.*.sort_order' => ['nullable', 'integer', 'min:0']]);
        foreach ($data['components'] as $component) {
            $type = EquipmentItem::with('unitOfMeasure')->findOrFail($component['equipment_item_id']);
            abort_unless($type->status === 'ACTIVE', 422, 'Thành phần không hoạt động.');
            if ($type->tracking_type === 'SERIAL' && fmod((float) $component['quantity'], 1.0) !== 0.0) {
                abort(422, 'Thiết bị SERIAL trong Kit phải có số lượng nguyên.');
            }
        }

        return $data;
    }

    private function syncSpecs(EquipmentItem $type, array $specifications): void
    {
        $type->specifications()->delete();
        foreach ($specifications as $specification) {
            $type->specifications()->create($specification);
        }
    }

    private function syncComponents(EquipmentKit $kit, array $components): void
    {
        $kit->components()->delete();
        foreach ($components as $index => $component) {
            $kit->components()->create(['equipment_item_id' => $component['equipment_item_id'], 'quantity' => $component['quantity'], 'notes' => $component['notes'] ?? null, 'sort_order' => $component['sort_order'] ?? $index]);
        }
    }

    private function assertParent(?int $parentId, ?EquipmentCategory $category = null): void
    {
        if (! $parentId) {
            return;
        } abort_if($category && $parentId === $category->id, 422, 'Danh mục không thể là cha của chính nó.');
        $seen = [];
        $current = EquipmentCategory::findOrFail($parentId);
        while ($current) {
            abort_if(in_array($current->id, $seen, true) || ($category && $current->id === $category->id), 422, 'Quan hệ danh mục tạo vòng lặp.');
            $seen[] = $current->id;
            $current = $current->parent;
        }
    }

    private function code(string $prefix): string
    {
        do {
            $code = $prefix.'-'.strtoupper(bin2hex(random_bytes(3)));
        } while (match ($prefix) {
            'CAT' => EquipmentCategory::withTrashed()->where('code', $code)->exists(), 'UOM' => EquipmentUnit::withTrashed()->where('code', $code)->exists(), 'EQ' => EquipmentItem::withTrashed()->where('code', $code)->exists(), default => EquipmentKit::withTrashed()->where('code', $code)->exists(),
        });

        return $code;
    }

    private function audit(Request $request, string $action, object $subject, ?array $before, ?array $after): void
    {
        AuditLog::create(['user_id' => $request->user()->id, 'action' => $action, 'subject_type' => $subject::class, 'subject_id' => $subject->id, 'changes' => ['before' => $before, 'after' => $after], 'ip_address' => $request->ip()]);
    }
}
