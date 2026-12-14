<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangeCustomerStatusRequest;
use App\Http\Requests\ListCustomerRequest;
use App\Http\Requests\SaveCustomerRequest;
use App\Models\Customer;
use App\Services\CustomerManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class CustomerController extends Controller
{
    public function index(ListCustomerRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $query = Customer::query()
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(fn ($query) => $query->where('name', 'like', '%'.$search.'%')->orWhere('code', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')->orWhere('phone', 'like', '%'.$search.'%')))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->orderBy($filters['sort'] ?? 'name', $filters['direction'] ?? 'asc')->orderBy('id');

        return response()->json($query->paginate($filters['per_page'] ?? 15)->withQueryString());
    }

    public function show(Customer $customer): JsonResponse
    {
        Gate::authorize('view', $customer);

        return response()->json($customer);
    }

    public function store(SaveCustomerRequest $request, CustomerManagementService $service): JsonResponse
    {
        return response()->json($service->save(new Customer, $request->validated(), $request->user()), 201);
    }

    public function update(SaveCustomerRequest $request, Customer $customer, CustomerManagementService $service): JsonResponse
    {
        return response()->json($service->save($customer, $request->validated(), $request->user()));
    }

    public function status(ChangeCustomerStatusRequest $request, Customer $customer, CustomerManagementService $service): JsonResponse
    {
        $service->changeStatus($customer, $request->validated('status'), $request->user());

        return response()->json(['status' => $customer->fresh()->status]);
    }
}
