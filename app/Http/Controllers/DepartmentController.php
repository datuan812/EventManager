<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangeDirectoryStatusRequest;
use App\Http\Requests\ListDirectoryRequest;
use App\Http\Requests\SaveDepartmentRequest;
use App\Models\Department;
use App\Services\DirectoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DepartmentController extends Controller
{
    public function index(ListDirectoryRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', Department::class);
        $filters = $request->validated();
        $query = Department::query();
        if ($request->user()->hasPermissionScope('employees.view', 'ALL')) {
            $query->withCount('employees')->with('head:id,name');
        } else {
            $query->select(['id', 'code', 'name', 'notes', 'status', 'created_at', 'updated_at']);
        }
        $query->when($filters['search'] ?? null, fn ($query, $search) => $query->where(fn ($query) => $query->where('name', 'like', '%'.$search.'%')->orWhere('code', 'like', '%'.$search.'%')))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderBy($filters['sort'] ?? 'name', $filters['direction'] ?? 'asc')->orderBy('id');

        return response()->json($query->paginate($filters['per_page'] ?? 15)->withQueryString());
    }

    public function show(Request $request, Department $department): JsonResponse
    {
        Gate::authorize('view', $department);
        if ($request->user()->hasPermissionScope('employees.view', 'ALL')) {
            $department->load(['head:id,name', 'employees:id,department_id,name,code,status']);
        } else {
            $department->makeHidden('head_employee_id');
        }

        return response()->json($department);
    }

    public function store(SaveDepartmentRequest $request, DirectoryService $service): JsonResponse
    {
        $department = $service->save(new Department, $request->validated(), $request->user());

        return response()->json($department, 201);
    }

    public function update(SaveDepartmentRequest $request, Department $department, DirectoryService $service): JsonResponse
    {
        return response()->json($service->save($department, $request->validated(), $request->user()));
    }

    public function status(ChangeDirectoryStatusRequest $request, Department $department, DirectoryService $service): JsonResponse
    {
        $service->changeStatus($department, $request->validated('status'), $request->user());

        return response()->json(['status' => $department->fresh()->status]);
    }
}
