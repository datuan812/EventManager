<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignRolePermissionsRequest;
use App\Http\Requests\SaveRoleRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Services\RoleManagementService;
use App\Support\PermissionRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoleManagementController extends Controller
{
    public function store(SaveRoleRequest $request, RoleManagementService $service): JsonResponse
    {
        $role = $service->create($request->validated(), $request->user());

        return response()->json(['id' => $role->id], 201);
    }

    public function update(SaveRoleRequest $request, Role $role, RoleManagementService $service): JsonResponse
    {
        $service->update($role, $request->validated(), $request->user());

        return response()->json(['message' => 'Vai trò đã được cập nhật.']);
    }

    public function assignPermissions(AssignRolePermissionsRequest $request, Role $role, RoleManagementService $service): JsonResponse
    {
        $service->assignPermissions($role, $request->validated(), $request->user());

        return response()->json(['message' => 'Quyền đã được cập nhật.']);
    }

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('roles.view', 'ALL'), 403);

        $roles = Role::with('permissions:id,code,name')->withCount(['users', 'permissions'])->orderBy('id')->paginate(50);
        $roles->through(function (Role $role): Role {
            $role->setAttribute('invalid_permission_scopes', $role->permissions->filter(fn (Permission $permission): bool => ! in_array($permission->pivot->scope, PermissionRegistry::supportedScopes($permission->code), true))->map(fn (Permission $permission): array => ['permission' => $permission->code, 'scope' => $permission->pivot->scope])->values()->all());
            $role->setAttribute('module_count', $role->permissions->map(fn (Permission $permission): string => PermissionRegistry::metadata($permission)['module'])->unique()->count());

            return $role;
        });

        return response()->json($roles);
    }

    public function permissions(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasPermissionScope('roles.view', 'ALL'), 403);

        return response()->json(PermissionRegistry::all());
    }
}
