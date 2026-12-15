<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\EquipmentAsset;
use App\Models\EquipmentItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EquipmentAssetController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize($request, 'equipment-assets.view');
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'equipment_item_id' => ['nullable', 'integer'], 'ownership_type' => ['nullable', 'in:OWNED,RENTED'], 'condition_status' => ['nullable', 'in:GOOD,DAMAGED,MAINTENANCE,LOST,DISPOSED'], 'lifecycle_status' => ['nullable', 'in:REGISTERED,IN_STOCK,ALLOCATED,IN_USE,IN_TRANSIT,PENDING_INSPECTION,OUT_OF_SERVICE']]);
        $query = EquipmentAsset::with('item:id,code,name,tracking_type')->when($data['search'] ?? null, fn (Builder $q, string $v) => $q->where(fn (Builder $i) => $i->where('asset_code', 'like', "%{$v}%")->orWhere('manufacturer_serial', 'like', "%{$v}%")))->when($data['equipment_item_id'] ?? null, fn (Builder $q, int $v) => $q->where('equipment_item_id', $v))->when($data['ownership_type'] ?? null, fn (Builder $q, string $v) => $q->where('ownership_type', $v))->when($data['condition_status'] ?? null, fn (Builder $q, string $v) => $q->where('condition_status', $v))->when($data['lifecycle_status'] ?? null, fn (Builder $q, string $v) => $q->where('lifecycle_status', $v));
        $this->authorize($request, 'equipment-assets.view');

        $result = $query->latest()->paginate(20);
        if (! $request->user()->hasPermissionScope('equipment-assets.view-value', 'ALL')) {
            $result->getCollection()->transform(fn (EquipmentAsset $asset) => $this->withoutValue($asset));
        }

        return response()->json($result);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize($request, 'equipment-assets.create');
        $data = $request->validate($this->rules());
        $item = EquipmentItem::findOrFail($data['equipment_item_id']);
        abort_if($item->tracking_type !== 'SERIAL' || $item->status !== 'ACTIVE', 422, 'Chỉ được đăng ký tài sản cho loại thiết bị SERIAL đang hoạt động.');
        $asset = DB::transaction(fn () => $this->createAsset($request, $data));
        $created = $request->user()->hasPermissionScope('equipment-assets.view-value', 'ALL') ? $asset->toArray() : $this->withoutValue($asset)->toArray();
        $this->audit($request, 'equipment.asset_created', $asset, null, $created);

        $asset->load('item');

        return response()->json($request->user()->hasPermissionScope('equipment-assets.view-value', 'ALL') ? $asset : $this->withoutValue($asset), 201);
    }

    public function bulkStore(Request $request): JsonResponse
    {
        $this->authorize($request, 'equipment-assets.bulk-create');
        $data = $request->validate($this->rules() + ['quantity' => ['required', 'integer', 'between:1,100'], 'manufacturer_serials' => ['nullable', 'array', 'max:100'], 'manufacturer_serials.*' => ['nullable', 'string', 'max:150']]);
        $item = EquipmentItem::findOrFail($data['equipment_item_id']);
        abort_if($item->tracking_type !== 'SERIAL' || $item->status !== 'ACTIVE', 422, 'Chỉ được đăng ký tài sản cho loại thiết bị SERIAL đang hoạt động.');
        $assets = DB::transaction(function () use ($request, $data): array {
            $result = [];
            for ($i = 0; $i < $data['quantity']; $i++) {
                $copy = $data;
                $copy['manufacturer_serial'] = $data['manufacturer_serials'][$i] ?? null;
                unset($copy['quantity'], $copy['manufacturer_serials']);
                $result[] = $this->createAsset($request, $copy);
            }

            return $result;
        });
        $this->audit($request, 'equipment.assets_bulk_created', $assets[0], null, ['count' => count($assets)]);

        return response()->json(['data' => $assets], 201);
    }

    public function show(Request $request, EquipmentAsset $asset): JsonResponse
    {
        $this->authorize($request, 'equipment-assets.view-detail');

        $asset->load('item');

        return response()->json($request->user()->hasPermissionScope('equipment-assets.view-value', 'ALL') ? $asset : $this->withoutValue($asset));
    }

    public function update(Request $request, EquipmentAsset $asset): JsonResponse
    {
        $this->authorize($request, 'equipment-assets.update');
        $data = $request->validate($this->rules(true));
        if (array_key_exists('purchase_price', $data) || array_key_exists('asset_value', $data)) {
            abort_unless($request->user()->hasPermissionScope('equipment-assets.update-value', 'ALL'), 403);
        }
        unset($data['equipment_item_id'], $data['lifecycle_status']);
        $before = $asset->toArray();
        $asset->update($data + ['updated_by' => $request->user()->id]);
        $after = $asset->fresh()->toArray();
        if (! $request->user()->hasPermissionScope('equipment-assets.view-value', 'ALL')) {
            unset($before['purchase_price'], $before['asset_value'], $after['purchase_price'], $after['asset_value']);
        }
        $this->audit($request, 'equipment.asset_updated', $asset, $before, $after);

        $asset->fresh('item');

        return response()->json($request->user()->hasPermissionScope('equipment-assets.view-value', 'ALL') ? $asset : $this->withoutValue($asset));
    }

    public function qr(Request $request, EquipmentAsset $asset): JsonResponse
    {
        $this->authorize($request, 'equipment-assets.view-qr');
        if (! $asset->qr_identifier) {
            $asset->update(['qr_identifier' => 'em:v1:asset:'.Str::random(40)]);
        }

        return response()->json(['identifier' => $asset->qr_identifier, 'payload' => config('app.url').'/workspace/equipment-assets/scan?code='.urlencode($asset->qr_identifier)]);
    }

    public function scan(Request $request): JsonResponse
    {
        $this->authorize($request, 'equipment-qr.scan');
        $data = $request->validate(['code' => ['required', 'string', 'max:200']]);
        if (str_starts_with($data['code'], 'em:v1:type:')) {
            $type = EquipmentItem::with(['category:id,name,code', 'unitOfMeasure:id,name,symbol'])->find((int) str_replace('em:v1:type:', '', $data['code']));
            abort_unless($type, 404, 'Mã QR loại thiết bị không hợp lệ.');

            return response()->json(['kind' => 'EQUIPMENT_TYPE', 'type' => $type]);
        }
        $asset = EquipmentAsset::where('qr_identifier', $data['code'])->first();
        abort_unless($asset, 404, 'Mã QR không hợp lệ hoặc không tồn tại.');

        return response()->json($asset->load('item'));
    }

    public function typeQr(Request $request, EquipmentItem $type): JsonResponse
    {
        $this->authorize($request, 'equipment-types.view-qr');

        return response()->json(['identifier' => 'em:v1:type:'.$type->id, 'payload' => config('app.url').'/workspace/equipment-assets/scan?type='.$type->id]);
    }

    public function image(Request $request, EquipmentAsset $asset): JsonResponse
    {
        $this->authorize($request, 'equipment-assets.update');
        $file = $request->validate(['image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']])['image'];
        if ($asset->image_path) {
            Storage::disk('public')->delete($asset->image_path);
        } $path = $file->store('equipment-assets', 'public');
        $asset->update(['image_path' => $path, 'updated_by' => $request->user()->id]);

        return response()->json($asset->fresh());
    }

    public function deleteImage(Request $request, EquipmentAsset $asset): JsonResponse
    {
        $this->authorize($request, 'equipment-assets.update');
        if ($asset->image_path) {
            Storage::disk('public')->delete($asset->image_path);
        } $asset->update(['image_path' => null]);

        return response()->json($asset->fresh());
    }

    private function createAsset(Request $request, array $data): EquipmentAsset
    {
        do {
            $code = 'AST-'.strtoupper(Str::random(10));
        } while (EquipmentAsset::withTrashed()->where('asset_code', $code)->exists());

        return EquipmentAsset::create($data + ['asset_code' => $data['asset_code'] ?? $code, 'lifecycle_status' => 'REGISTERED', 'condition_status' => $data['condition_status'] ?? 'GOOD', 'ownership_type' => $data['ownership_type'] ?? 'OWNED', 'created_by' => $request->user()->id]);
    }

    private function rules(bool $update = false): array
    {
        return ['equipment_item_id' => [$update ? 'sometimes' : 'required', 'integer', 'exists:equipment_items,id'], 'asset_code' => ['nullable', 'string', 'max:80', 'unique:equipment_assets,asset_code'], 'manufacturer_serial' => ['nullable', 'string', 'max:150'], 'display_name' => ['nullable', 'string', 'max:150'], 'ownership_type' => ['nullable', 'in:OWNED,RENTED'], 'condition_status' => ['nullable', 'in:GOOD,DAMAGED,MAINTENANCE,LOST,DISPOSED'], 'purchased_at' => ['nullable', 'date'], 'purchase_price' => ['nullable', 'numeric', 'min:0'], 'asset_value' => ['nullable', 'numeric', 'min:0'], 'warranty_starts_at' => ['nullable', 'date'], 'warranty_ends_at' => ['nullable', 'date', 'after_or_equal:warranty_starts_at'], 'source_name' => ['nullable', 'string', 'max:150'], 'notes' => ['nullable', 'string', 'max:5000']];
    }

    private function authorize(Request $request, string $permission): void
    {
        abort_unless($request->user()->hasPermissionScope($permission, 'ALL'), 403);
    }

    private function audit(Request $request, string $action, EquipmentAsset $asset, mixed $before, mixed $after): void
    {
        AuditLog::create(['user_id' => $request->user()->id, 'action' => $action, 'subject_type' => EquipmentAsset::class, 'subject_id' => $asset->id, 'changes' => ['before' => $before, 'after' => $after], 'ip_address' => $request->ip()]);
    }

    private function withoutValue(EquipmentAsset $asset): EquipmentAsset
    {
        return $asset->makeHidden(['purchase_price', 'asset_value', 'source_name']);
    }
}
