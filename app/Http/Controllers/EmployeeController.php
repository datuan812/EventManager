<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangeEmployeeStatusRequest;
use App\Http\Requests\CreateEmployeeAndUserRequest;
use App\Http\Requests\CreateEmployeeUserRequest;
use App\Http\Requests\CreateEmployeeWithExistingUserRequest;
use App\Http\Requests\LinkEmployeeUserRequest;
use App\Http\Requests\ListEmployeeRequest;
use App\Http\Requests\ListUsersRequest;
use App\Http\Requests\SaveEmployeeRequest;
use App\Http\Requests\UploadEmployeeAvatarRequest;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\User;
use App\Services\EmployeeManagementService;
use App\Services\EmployeeVisibility;
use App\Services\UserManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeController extends Controller
{
    public function store(SaveEmployeeRequest $request, EmployeeManagementService $service): JsonResponse
    {
        $employee = $service->save(new Employee, $request->validated(), $request->user());

        return response()->json($employee->makeHidden(['user_id', 'avatar_path']), 201);
    }

    public function storeWithUser(CreateEmployeeAndUserRequest $request, EmployeeManagementService $service, UserManagementService $users): JsonResponse
    {
        $employee = $service->createWithUser($request->validated(), $request->user(), $users);

        return response()->json($employee->makeHidden(['user_id', 'avatar_path']), 201);
    }

    public function storeWithExistingUser(CreateEmployeeWithExistingUserRequest $request, EmployeeManagementService $service): JsonResponse
    {
        $employee = $service->createWithExistingUser($request->validated(), $request->user());

        return response()->json($employee->makeHidden(['user_id', 'avatar_path']), 201);
    }

    public function availableUsers(ListUsersRequest $request): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('employees.link-user', 'ALL')
            && $request->user()->hasPermissionScope('users.view', 'ALL'), 403);
        $filters = $request->validated();
        $users = User::query()
            ->select(['id', 'name', 'username', 'email', 'status'])
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('employees')->whereColumn('employees.user_id', 'users.id'))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(fn ($query) => $query->where('name', 'like', '%'.$search.'%')->orWhere('username', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')))
            ->orderBy('id')->paginate($filters['per_page'] ?? 15)->withQueryString();

        return response()->json($users);
    }

    public function update(SaveEmployeeRequest $request, Employee $employee, EmployeeManagementService $service): JsonResponse
    {
        $employee = $service->save($employee, $request->validated(), $request->user());

        return response()->json($employee->makeHidden(['user_id', 'avatar_path']));
    }

    public function status(ChangeEmployeeStatusRequest $request, Employee $employee, EmployeeManagementService $service): JsonResponse
    {
        $service->changeStatus($employee, $request->validated('status'), $request->user());

        return response()->json(['status' => $employee->fresh()->status]);
    }

    public function linkUser(LinkEmployeeUserRequest $request, Employee $employee, EmployeeManagementService $service): JsonResponse
    {
        $id = $request->validated('user_id');
        $service->linkUser($employee, $id === null ? null : (int) $id, $request->user());

        return response()->json(['message' => 'Đã cập nhật liên kết tài khoản.']);
    }

    public function createUser(CreateEmployeeUserRequest $request, Employee $employee, EmployeeManagementService $service, UserManagementService $users): JsonResponse
    {
        $service->createUser($employee, $request->validated(), $request->user(), $users);

        return response()->json(['message' => 'Đã tạo và liên kết tài khoản.'], 201);
    }

    public function activity(Request $request, Employee $employee): JsonResponse
    {
        Gate::authorize('viewActivity', $employee);

        $query = AuditLog::query()->where('subject_type', Employee::class)->where('subject_id', $employee->id);
        $canViewUsers = $request->user()->hasPermissionScope('users.view', 'ALL');
        if ($canViewUsers) {
            $query->with('user:id,name');
        }
        $logs = $query->orderByDesc('id')->paginate(15, ['id', 'user_id', 'action', 'changes', 'created_at']);
        if (! $canViewUsers) {
            $logs->getCollection()->makeHidden('user_id');
        }

        return response()->json($logs);
    }

    public function uploadAvatar(UploadEmployeeAvatarRequest $request, Employee $employee, EmployeeManagementService $service): JsonResponse
    {
        $path = $request->file('avatar')->store('employee-avatars', 'local');
        if (! is_string($path)) {
            abort(500);
        }
        try {
            DB::transaction(function () use ($request, $employee, $service, $path): void {
                $employee = Employee::whereKey($employee->id)->lockForUpdate()->firstOrFail();
                $employee->update(['avatar_path' => $path]);
                $service->audit($request->user(), $employee, 'employee.avatar_updated', ['avatar_path']);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return response()->json(['message' => 'Đã cập nhật ảnh đại diện.']);
    }

    public function avatar(Employee $employee): StreamedResponse
    {
        Gate::authorize('view', $employee);
        abort_unless($employee->avatar_path && Storage::disk('local')->exists($employee->avatar_path), 404);

        return Storage::disk('local')->response($employee->avatar_path);
    }

    public function index(ListEmployeeRequest $request, EmployeeVisibility $visibility): JsonResponse
    {
        $filters = $request->validated();
        $query = $visibility->query($request->user())
            ->select(['id', 'code', 'name', 'email', 'phone', 'department_id', 'position_id', 'employee_type', 'status', 'started_at'])
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(fn ($query) => $query->where('name', 'like', '%'.$search.'%')->orWhere('code', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')->orWhere('phone', 'like', '%'.$search.'%')))
            ->when($filters['status'] ?? null, fn ($query, $value) => $query->where('status', $value))
            ->when($filters['employee_type'] ?? null, fn ($query, $value) => $query->where('employee_type', $value))
            ->when($filters['department_id'] ?? null, fn ($query, $value) => $query->where('department_id', $value))
            ->when($filters['position_id'] ?? null, fn ($query, $value) => $query->where('position_id', $value))
            ->orderBy($filters['sort'] ?? 'name', $filters['direction'] ?? 'asc')->orderBy('id');
        $canViewDepartments = $request->user()->hasPermissionScope('departments.view', 'ALL');
        $canViewPositions = $request->user()->hasPermissionScope('positions.view', 'ALL');
        if ($canViewDepartments) {
            $query->with('department:id,name');
        }
        if ($canViewPositions) {
            $query->with('position:id,name');
        }

        $employees = $query->paginate($filters['per_page'] ?? 15)->withQueryString();
        if (! $canViewDepartments) {
            $employees->getCollection()->makeHidden('department_id');
        }
        if (! $canViewPositions) {
            $employees->getCollection()->makeHidden('position_id');
        }

        return response()->json($employees);
    }

    public function show(Request $request, Employee $employee): JsonResponse
    {
        Gate::authorize('view', $employee);
        if ($request->user()->hasPermissionScope('departments.view', 'ALL')) {
            $employee->load('department:id,name');
        } else {
            $employee->makeHidden('department_id');
        }
        if ($request->user()->hasPermissionScope('positions.view', 'ALL')) {
            $employee->load('position:id,name');
        } else {
            $employee->makeHidden('position_id');
        }
        if (! $request->user()->hasPermissionScope('employees.view', 'ALL')) {
            $employee->makeHidden('manager_id');
        }
        if ($request->user()->hasPermissionScope('users.view', 'ALL')
            || ($employee->user_id === $request->user()->id && $request->user()->hasPermissionScope('users.view', 'SELF'))) {
            $employee->load(['user:id,name,username,email,status', 'user.roles:id,code,name']);
        } else {
            $employee->makeHidden('user_id');
        }

        $employee->setAttribute('avatar_url', $employee->avatar_path ? route('management.employees.avatar', $employee) : null);
        $employee->makeHidden('avatar_path');

        return response()->json($employee);
    }
}
