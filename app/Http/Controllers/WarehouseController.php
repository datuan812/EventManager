<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use App\Models\WarehouseStaffAssignment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WarehouseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorizePermission($request, 'warehouses.view');
        $query = $this->scope($request, 'warehouses.view')->withCount(['locations', 'staffAssignments' => fn ($q) => $q->where('status', 'ACTIVE')])->with('responsibleStaff.employee');
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', 'in:ACTIVE,INACTIVE']]);
        $query->when($data['search'] ?? null, fn (Builder $q, string $value) => $q->where(fn (Builder $inner) => $inner->where('code', 'like', "%{$value}%")->orWhere('name', 'like', "%{$value}%")->orWhere('address', 'like', "%{$value}%")))->when($data['status'] ?? null, fn (Builder $q, string $value) => $q->where('status', $value));

        return response()->json($query->orderBy('name')->paginate(20));
    }

    public function stats(Request $request): JsonResponse
    {
        $this->authorizePermission($request, 'warehouses.view');
        $query = $this->scope($request, 'warehouses.view');

        return response()->json(['total' => (clone $query)->count(), 'active' => (clone $query)->where('status', 'ACTIVE')->count(), 'locations' => WarehouseLocation::whereIn('warehouse_id', $query->select('id'))->count(), 'staff' => WarehouseStaffAssignment::whereIn('warehouse_id', $query->select('id'))->where('status', 'ACTIVE')->count()]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizePermission($request, 'warehouses.create');
        $data = $request->validate($this->warehouseRules());
        $warehouse = Warehouse::create($data + ['code' => $data['code'] ?? $this->code(), 'status' => 'ACTIVE', 'created_by' => $request->user()->id]);
        $this->audit($request, 'warehouse.created', $warehouse, null, $warehouse->toArray());

        return response()->json($warehouse, 201);
    }

    public function show(Request $request, Warehouse $warehouse): JsonResponse
    {
        $this->authorizeWarehouse($request, 'warehouses.view-detail', $warehouse);
        $warehouse->loadCount(['locations', 'staffAssignments' => fn ($q) => $q->where('status', 'ACTIVE')]);

        return response()->json($warehouse);
    }

    public function activity(Request $request, Warehouse $warehouse): JsonResponse
    {
        $this->authorizeWarehouse($request, 'warehouses.view-detail', $warehouse);

        return response()->json(AuditLog::where('subject_type', Warehouse::class)->where('subject_id', $warehouse->id)->with('user:id,name')->latest()->paginate(30));
    }

    public function update(Request $request, Warehouse $warehouse): JsonResponse
    {
        $this->authorizeWarehouse($request, 'warehouses.update', $warehouse);
        $data = $request->validate($this->warehouseRules(true, $warehouse));
        $before = $warehouse->toArray();
        $warehouse->update($data + ['updated_by' => $request->user()->id]);
        $this->audit($request, 'warehouse.updated', $warehouse, $before, $warehouse->fresh()->toArray());

        return response()->json($warehouse->fresh());
    }

    public function status(Request $request, Warehouse $warehouse): JsonResponse
    {
        $this->authorizeWarehouse($request, 'warehouses.status', $warehouse);
        $data = $request->validate(['status' => ['required', 'in:ACTIVE,INACTIVE']]);
        $before = $warehouse->toArray();
        $warehouse->update($data + ['updated_by' => $request->user()->id]);
        $this->audit($request, 'warehouse.status_changed', $warehouse, $before, $warehouse->fresh()->toArray());

        return response()->json($warehouse->fresh());
    }

    public function locations(Request $request, Warehouse $warehouse): JsonResponse
    {
        $this->authorizeWarehouse($request, 'warehouse-locations.view', $warehouse);
        $query = WarehouseLocation::where('warehouse_id', $warehouse->id)->with('children')->orderBy('sort_order')->orderBy('name');
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'location_type' => ['nullable', 'in:ZONE,RACK,BIN'], 'purpose' => ['nullable', 'in:STORAGE,STAGING,RECEIVING,INSPECTION,QUARANTINE,MAINTENANCE,DISPOSAL'], 'status' => ['nullable', 'in:ACTIVE,INACTIVE']]);
        $query->when($data['search'] ?? null, fn (Builder $q, string $value) => $q->where(fn (Builder $i) => $i->where('code', 'like', "%{$value}%")->orWhere('name', 'like', "%{$value}%")))->when($data['location_type'] ?? null, fn (Builder $q, string $value) => $q->where('location_type', $value))->when($data['purpose'] ?? null, fn (Builder $q, string $value) => $q->where('purpose', $value))->when($data['status'] ?? null, fn (Builder $q, string $value) => $q->where('status', $value));

        return response()->json($query->get());
    }

    public function storeLocation(Request $request, Warehouse $warehouse): JsonResponse
    {
        $this->authorizeWarehouse($request, 'warehouse-locations.create', $warehouse);
        abort_if($warehouse->status !== 'ACTIVE', 422, 'Không thể tạo vị trí trong kho không hoạt động.');
        $data = $request->validate($this->locationRules($warehouse));
        $this->validateParent($warehouse, $data['parent_id'] ?? null, $data['location_type']);
        $location = $warehouse->locations()->create($data + ['code' => $data['code'] ?? $this->locationCode($warehouse), 'status' => 'ACTIVE']);
        $this->audit($request, 'warehouse.location_created', $location, null, $location->toArray());

        return response()->json($location, 201);
    }

    public function updateLocation(Request $request, WarehouseLocation $location): JsonResponse
    {
        $this->authorizeWarehouse($request, 'warehouse-locations.update', $location->warehouse);
        $data = $request->validate($this->locationRules($location->warehouse, $location));
        $this->validateParent($location->warehouse, $data['parent_id'] ?? $location->parent_id, $data['location_type'] ?? $location->location_type, $location);
        $before = $location->toArray();
        $location->update($data);
        $this->audit($request, 'warehouse.location_updated', $location, $before, $location->fresh()->toArray());

        return response()->json($location->fresh());
    }

    public function locationStatus(Request $request, WarehouseLocation $location): JsonResponse
    {
        $this->authorizeWarehouse($request, 'warehouse-locations.status', $location->warehouse);
        $data = $request->validate(['status' => ['required', 'in:ACTIVE,INACTIVE']]);
        $before = $location->toArray();
        $location->update($data);
        $this->audit($request, 'warehouse.location_status_changed', $location, $before, $location->fresh()->toArray());

        return response()->json($location->fresh());
    }

    public function staff(Request $request, Warehouse $warehouse): JsonResponse
    {
        $this->authorizeWarehouse($request, 'warehouse-staff.view', $warehouse);

        return response()->json($warehouse->staffAssignments()->with(['employee.department', 'employee.position'])->latest('starts_at')->paginate(30));
    }

    public function assignStaff(Request $request, Warehouse $warehouse): JsonResponse
    {
        $this->authorizeWarehouse($request, 'warehouse-staff.assign', $warehouse);
        $data = $request->validate(['employee_id' => ['required', 'integer', 'exists:employees,id'], 'responsibility' => ['required', 'in:MANAGER,KEEPER,STAFF'], 'starts_at' => ['required', 'date'], 'ends_at' => ['nullable', 'date', 'after:starts_at'], 'notes' => ['nullable', 'string', 'max:2000']]);
        $employee = Employee::findOrFail($data['employee_id']);
        abort_if($employee->status !== 'ACTIVE', 422, 'Chỉ được phân công nhân viên đang hoạt động.');
        $overlap = $warehouse->staffAssignments()->where('employee_id', $employee->id)->where('responsibility', $data['responsibility'])->where('status', 'ACTIVE')->where(function (Builder $q) use ($data) {
            $q->whereNull('ends_at')->orWhere('ends_at', '>', $data['starts_at']);
        })->where('starts_at', '<', $data['ends_at'] ?? '9999-12-31')->exists();
        abort_if($overlap, 422, 'Phân công cùng trách nhiệm đang bị trùng thời gian.');
        $assignment = $warehouse->staffAssignments()->create($data + ['status' => 'ACTIVE', 'assigned_by' => $request->user()->id]);
        $this->audit($request, 'warehouse.staff_assigned', $assignment, null, $assignment->toArray());

        return response()->json($assignment->load('employee'), 201);
    }

    public function endStaff(Request $request, WarehouseStaffAssignment $assignment): JsonResponse
    {
        $this->authorizeWarehouse($request, 'warehouse-staff.end-assignment', $assignment->warehouse);
        $data = $request->validate(['ends_at' => ['nullable', 'date']]);
        $before = $assignment->toArray();
        $assignment->update(['status' => 'ENDED', 'ends_at' => $data['ends_at'] ?? now()]);
        $this->audit($request, 'warehouse.staff_assignment_ended', $assignment, $before, $assignment->fresh()->toArray());

        return response()->json($assignment->fresh());
    }

    public function updateStaff(Request $request, WarehouseStaffAssignment $assignment): JsonResponse
    {
        $this->authorizeWarehouse($request, 'warehouse-staff.update', $assignment->warehouse);
        $data = $request->validate(['responsibility' => ['sometimes', 'in:MANAGER,KEEPER,STAFF'], 'starts_at' => ['sometimes', 'date'], 'ends_at' => ['nullable', 'date', 'after:starts_at'], 'notes' => ['nullable', 'string', 'max:2000']]);
        $before = $assignment->toArray();
        $assignment->update($data);
        $this->audit($request, 'warehouse.staff_assignment_updated', $assignment, $before, $assignment->fresh()->toArray());

        return response()->json($assignment->fresh());
    }

    private function scope(Request $request, string $permission): Builder
    {
        $scopes = $request->user()->effectivePermissions()[$permission] ?? [];
        $query = Warehouse::query();
        if (in_array('ALL', $scopes, true)) {
            return $query;
        }
        $employeeId = $request->user()->employee?->id;
        abort_unless($employeeId && array_intersect($scopes, ['ASSIGNED', 'MANAGED']), 403);

        return $query->whereHas('staffAssignments', function (Builder $q) use ($employeeId, $scopes): void {
            $q->where('status', 'ACTIVE')->where(function (Builder $i) use ($employeeId, $scopes): void {
                if (in_array('ASSIGNED', $scopes, true)) {
                    $i->where('employee_id', $employeeId);
                }
                if (in_array('MANAGED', $scopes, true)) {
                    $method = in_array('ASSIGNED', $scopes, true) ? 'orWhere' : 'where';
                    $i->{$method}(fn (Builder $managed): Builder => $managed->where('employee_id', $employeeId)->where('responsibility', 'MANAGER'));
                }
            });
        });
    }

    private function authorizePermission(Request $request, string $permission): void
    {
        abort_unless($request->user()->hasPermissionScope($permission, 'ALL') || $request->user()->hasPermissionScope($permission, 'ASSIGNED') || $request->user()->hasPermissionScope($permission, 'MANAGED'), 403);
    }

    private function authorizeWarehouse(Request $request, string $permission, Warehouse $warehouse): void
    {
        $this->authorizePermission($request, $permission);
        abort_unless($this->scope($request, $permission)->whereKey($warehouse->id)->exists(), 403);
    }

    private function warehouseRules(bool $update = false, ?Warehouse $warehouse = null): array
    {
        $unique = 'unique:warehouses,code'.($update ? ','.$warehouse?->id : '');

        return ['code' => [$update ? 'sometimes' : 'nullable', 'string', 'max:50', $unique], 'name' => [$update ? 'sometimes' : 'required', 'string', 'max:150'], 'address' => ['nullable', 'string', 'max:500'], 'contact_name' => ['nullable', 'string', 'max:100'], 'contact_phone' => ['nullable', 'string', 'max:40'], 'contact_email' => ['nullable', 'email', 'max:150'], 'description' => ['nullable', 'string', 'max:5000'], 'notes' => ['nullable', 'string', 'max:5000']];
    }

    private function locationRules(Warehouse $warehouse, ?WarehouseLocation $location = null): array
    {
        $unique = Rule::unique('warehouse_locations', 'code')->where(fn ($query) => $query->where('warehouse_id', $warehouse->id));
        if ($location) {
            $unique->ignore($location->id);
        }

        return ['parent_id' => ['nullable', 'integer', 'exists:warehouse_locations,id'], 'code' => [$location ? 'sometimes' : 'nullable', 'string', 'max:50', $unique], 'name' => ['required', 'string', 'max:150'], 'location_type' => ['required', 'in:ZONE,RACK,BIN'], 'purpose' => ['required', 'in:STORAGE,STAGING,RECEIVING,INSPECTION,QUARANTINE,MAINTENANCE,DISPOSAL'], 'description' => ['nullable', 'string', 'max:3000'], 'sort_order' => ['nullable', 'integer', 'min:0']];
    }

    private function validateParent(Warehouse $warehouse, ?int $parentId, string $type, ?WarehouseLocation $location = null): void
    {
        if (! $parentId) {
            return;
        } $parent = WarehouseLocation::where('warehouse_id', $warehouse->id)->findOrFail($parentId);
        $ancestor = $parent;
        while ($ancestor) {
            abort_if($location && $ancestor->id === $location->id, 422, 'Cấu trúc vị trí tạo thành vòng lặp.');
            $ancestor = $ancestor->parent;
        } abort_if($parent->location_type === 'BIN', 422, 'BIN không thể chứa vị trí con.');
        $allowed = ['ZONE' => ['RACK', 'BIN'], 'RACK' => ['BIN']];
        abort_if(isset($allowed[$parent->location_type]) && ! in_array($type, $allowed[$parent->location_type], true), 422, 'Loại vị trí con không hợp lệ.');
    }

    private function code(): string
    {
        do {
            $code = 'WH-'.str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        } while (Warehouse::withTrashed()->where('code', $code)->exists());

        return $code;
    }

    private function locationCode(Warehouse $warehouse): string
    {
        do {
            $code = 'LOC-'.str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        } while ($warehouse->locations()->withTrashed()->where('code', $code)->exists());

        return $code;
    }

    private function audit(Request $request, string $action, object $subject, mixed $before, mixed $after): void
    {
        AuditLog::create(['user_id' => $request->user()->id, 'action' => $action, 'subject_type' => $subject::class, 'subject_id' => $subject->getKey(), 'changes' => ['before' => $before, 'after' => $after], 'ip_address' => $request->ip()]);
    }
}
