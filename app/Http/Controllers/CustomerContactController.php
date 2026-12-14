<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveCustomerContactRequest;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Services\CustomerManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class CustomerContactController extends Controller
{
    public function index(Customer $customer): JsonResponse
    {
        Gate::authorize('view', $customer);

        return response()->json($customer->contacts()->orderByDesc('is_primary')->orderBy('id')->paginate(15));
    }

    public function store(SaveCustomerContactRequest $request, Customer $customer, CustomerManagementService $service): JsonResponse
    {
        return response()->json($service->saveContact($customer, null, $request->validated(), $request->user()), 201);
    }

    public function update(SaveCustomerContactRequest $request, Customer $customer, CustomerContact $contact, CustomerManagementService $service): JsonResponse
    {
        abort_unless($contact->customer_id === $customer->id, 404);

        return response()->json($service->saveContact($customer, $contact, $request->validated(), $request->user()));
    }
}
