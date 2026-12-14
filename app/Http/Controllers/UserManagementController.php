<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignUserRolesRequest;
use App\Http\Requests\ChangeUserStatusRequest;
use App\Http\Requests\ListUsersRequest;
use App\Http\Requests\ResetManagedPasswordRequest;
use App\Http\Requests\SaveManagedUserRequest;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class UserManagementController extends Controller
{
    public function store(SaveManagedUserRequest $request, UserManagementService $service): JsonResponse
    {
        $user = $service->create($request->validated(), $request->user());

        return response()->json(['id' => $user->id], 201);
    }

    public function update(SaveManagedUserRequest $request, User $user, UserManagementService $service): JsonResponse
    {
        $service->update($user, $request->validated(), $request->user());

        return response()->json(['message' => 'Tài khoản đã được cập nhật.']);
    }

    public function status(ChangeUserStatusRequest $request, User $user, UserManagementService $service): JsonResponse
    {
        $service->changeStatus($user, $request->validated('status'), $request->user());

        return response()->json(['message' => 'Trạng thái đã được cập nhật.']);
    }

    public function roles(AssignUserRolesRequest $request, User $user, UserManagementService $service): JsonResponse
    {
        $service->assignRoles($user, $request->validated('role_ids'), $request->user());

        return response()->json(['message' => 'Vai trò đã được cập nhật.']);
    }

    public function password(ResetManagedPasswordRequest $request, User $user, UserManagementService $service): JsonResponse
    {
        $service->resetPassword($user, $request->validated('password'), $request->user());

        return response()->json(['message' => 'Mật khẩu đã được đặt lại.']);
    }

    public function index(ListUsersRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $actor = $request->user();
        $users = User::query()
            ->select(['id', 'name', 'username', 'email', 'status', 'created_at'])
            ->with('roles:id,code,name')
            ->when(! $actor->hasPermissionScope('users.view', 'ALL'), fn ($query) => $query->whereKey($actor->id))
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(fn ($query) => $query
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('username', 'like', '%'.$search.'%'));
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['role'] ?? null, fn ($query, $role) => $query->whereHas('roles', fn ($query) => $query->where('code', $role)))
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return response()->json($users);
    }

    public function show(User $user): JsonResponse
    {
        Gate::authorize('view', $user);

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'status' => $user->status,
            'roles' => $user->roles()->select('roles.id', 'roles.code', 'roles.name')->get(),
        ]);
    }
}
