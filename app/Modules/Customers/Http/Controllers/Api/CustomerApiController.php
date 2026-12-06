<?php

namespace App\Modules\Customers\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Customers\Http\Requests\StoreCustomerRequest;
use App\Modules\Customers\Http\Requests\UpdateCustomerRequest;
use App\Modules\Customers\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('customers.view'), 403);

        $customers = Customer::query()
            ->withCount(['measurements', 'orders'])
            ->search($request->string('q')->toString())
            ->latest()
            ->paginate(25);

        return response()->json($customers);
    }

    public function store(StoreCustomerRequest $request): JsonResponse
    {
        $customer = Customer::query()->create($request->validated());

        return response()->json(['customer' => $customer], 201);
    }

    public function show(Request $request, Customer $customer): JsonResponse
    {
        abort_unless($request->user()?->can('customers.view'), 403);

        return response()->json([
            'customer' => $customer->load('measurements.template'),
        ]);
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): JsonResponse
    {
        $customer->update($request->validated());

        return response()->json(['customer' => $customer]);
    }
}
