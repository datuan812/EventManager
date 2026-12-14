<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangeDirectoryStatusRequest;
use App\Http\Requests\ListDirectoryRequest;
use App\Http\Requests\SavePositionRequest;
use App\Models\Position;
use App\Services\DirectoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PositionController extends Controller
{
    public function index(ListDirectoryRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', Position::class);
        $filters = $request->validated();
        $query = Position::query();
        if ($request->user()->hasPermissionScope('employees.view', 'ALL')) {
            $query->withCount('employees');
        }
        $query->when($filters['search'] ?? null, fn ($query, $search) => $query->where(fn ($query) => $query->where('name', 'like', '%'.$search.'%')->orWhere('code', 'like', '%'.$search.'%')))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderBy($filters['sort'] ?? 'name', $filters['direction'] ?? 'asc')->orderBy('id');

        return response()->json($query->paginate($filters['per_page'] ?? 15)->withQueryString());
    }

    public function show(Request $request, Position $position): JsonResponse
    {
        Gate::authorize('view', $position);
        if ($request->user()->hasPermissionScope('employees.view', 'ALL')) {
            $position->load('employees:id,position_id,name,code,status');
        }

        return response()->json($position);
    }

    public function store(SavePositionRequest $request, DirectoryService $service): JsonResponse
    {
        $position = $service->save(new Position, $request->validated(), $request->user());

        return response()->json($position, 201);
    }

    public function update(SavePositionRequest $request, Position $position, DirectoryService $service): JsonResponse
    {
        return response()->json($service->save($position, $request->validated(), $request->user()));
    }

    public function status(ChangeDirectoryStatusRequest $request, Position $position, DirectoryService $service): JsonResponse
    {
        $service->changeStatus($position, $request->validated('status'), $request->user());

        return response()->json(['status' => $position->fresh()->status]);
    }
}
