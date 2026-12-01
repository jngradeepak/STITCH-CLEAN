<?php

namespace App\Modules\Customers\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Customers\Http\Requests\StoreCustomerRequest;
use App\Modules\Customers\Http\Requests\UpdateCustomerRequest;
use App\Modules\Customers\Models\Customer;
use App\Modules\Measurements\Models\MeasurementTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->can('customers.view'), 403);

        $search = $request->string('q')->toString();

        $customers = Customer::query()
            ->withCount('measurements')
            ->search($search)
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('customers.index', [
            'customers' => $customers,
            'search' => $search,
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()?->can('customers.manage'), 403);

        return view('customers.create');
    }

    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        $customer = Customer::query()->create($request->validated());

        return redirect()->route('customers.show', $customer)
            ->with('status', 'Customer profile created.');
    }

    public function show(Request $request, Customer $customer): View
    {
        abort_unless($request->user()?->can('customers.view'), 403);

        $customer->load(['measurements.template']);
        $templates = MeasurementTemplate::query()
            ->where('is_active', true)
            ->orderBy('garment_name')
            ->get();

        return view('customers.show', [
            'customer' => $customer,
            'templates' => $templates,
        ]);
    }

    public function edit(Request $request, Customer $customer): View
    {
        abort_unless($request->user()?->can('customers.manage'), 403);

        return view('customers.edit', [
            'customer' => $customer,
        ]);
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validated());

        return redirect()->route('customers.show', $customer)
            ->with('status', 'Customer details updated.');
    }
}
