<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveVenueRequest;
use App\Models\AuditLog;
use App\Models\Venue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class VenueController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Venue::class);
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:255'], 'status' => ['nullable', Rule::in(['ACTIVE', 'INACTIVE'])], 'per_page' => ['nullable', 'integer', 'min:1', 'max:100']]);
        $query = Venue::query()->when($filters['search'] ?? null, fn ($query, $search) => $query->where(fn ($query) => $query->where('name', 'like', '%'.$search.'%')->orWhere('code', 'like', '%'.$search.'%')))->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))->orderBy('name')->orderBy('id');

        return response()->json($query->paginate($filters['per_page'] ?? 15)->withQueryString());
    }

    public function show(Venue $venue): JsonResponse
    {
        Gate::authorize('view', $venue);

        return response()->json($venue);
    }

    public function store(SaveVenueRequest $request): JsonResponse
    {
        $venue = DB::transaction(function () use ($request): Venue {
            do {
                $code = 'DD'.str_pad((string) random_int(0, 999999999999), 12, '0', STR_PAD_LEFT);
            } while (Venue::withTrashed()->where('code', $code)->exists());
            $venue = Venue::create([...$request->validated(), 'code' => $code]);
            $this->audit($request, $venue, 'venue.created', array_keys($request->validated()));

            return $venue;
        });

        return response()->json($venue, 201);
    }

    public function update(SaveVenueRequest $request, Venue $venue): JsonResponse
    {
        $venue = DB::transaction(function () use ($request, $venue): Venue {
            $venue = Venue::whereKey($venue->id)->lockForUpdate()->firstOrFail();
            $venue->update($request->validated());
            $this->audit($request, $venue, 'venue.updated', array_keys($request->validated()));

            return $venue;
        });

        return response()->json($venue);
    }

    public function status(Request $request, Venue $venue): JsonResponse
    {
        Gate::authorize('changeStatus', $venue);
        $data = $request->validate(['status' => ['required', Rule::in(['ACTIVE', 'INACTIVE'])]]);
        DB::transaction(function () use ($request, $venue, $data): void {
            $venue = Venue::whereKey($venue->id)->lockForUpdate()->firstOrFail();
            $previous = $venue->status;
            $venue->update($data);
            $this->audit($request, $venue, 'venue.status_changed', ['status'], ['from' => $previous, 'to' => $data['status']]);
        });

        return response()->json(['status' => $data['status']]);
    }

    private function audit(Request $request, Venue $venue, string $action, array $fields, array $details = []): void
    {
        AuditLog::create(['user_id' => $request->user()->id, 'action' => $action, 'subject_type' => Venue::class, 'subject_id' => $venue->id, 'changes' => ['fields' => $fields, ...$details], 'ip_address' => $request->ip()]);
    }
}
