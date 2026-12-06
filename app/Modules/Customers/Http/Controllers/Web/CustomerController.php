<?php

namespace App\Modules\Customers\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Customers\Http\Requests\StoreCustomerRequest;
use App\Modules\Customers\Http\Requests\UpdateCustomerRequest;
use App\Modules\Customers\Models\Customer;
use App\Modules\Measurements\Models\MeasurementTemplate;
use App\Support\Media\CompressedImageService;
use App\Support\Pagination\PaginatorHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function searchJson(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('customers.view') || $request->user()?->can('orders.create'), 403);

        $term = trim($request->string('q')->toString());

        $results = Customer::query()
            ->with('measurements.template')
            ->withCount('orders')
            ->search($term)
            ->orderBy('name')
            ->limit(30)
            ->get();

        return response()->json([
            'customers' => $results->map(fn (Customer $c): array => $this->serializeCustomer($c))->values(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeCustomer(Customer $c): array
    {
        $measurements = $c->relationLoaded('measurements') ? $c->measurements : collect();

        return [
            'id' => $c->id,
            'name' => $c->name,
            'phone' => $c->phone,
            'alternate_phone' => $c->alternate_phone,
            'total_orders' => (int) ($c->orders_count ?? $c->total_orders ?? 0),
            'notes' => $c->notes,
            'profile_url' => route('customers.show', $c),
            'measurements_count' => $measurements->count(),
            'measurements' => $measurements->map(fn ($m): array => [
                'id' => $m->id,
                'label' => ($m->template?->garment_name ?? 'Garment').' — '.$m->profile_label,
                'unit' => $m->unit ?? 'in',
                'values' => $m->measurements_json ?? [],
                'notes' => $m->notes,
            ])->values(),
        ];
    }

    public function index(Request $request): View
    {
        abort_unless($request->user()?->can('customers.view'), 403);

        $search = $request->string('q')->toString();
        $perPage = PaginatorHelper::resolvePerPage($request);

        $customers = Customer::query()
            ->withCount(['measurements', 'orders'])
            ->search($search)
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return view('customers.index', [
            'customers' => $customers,
            'search' => $search,
            'perPage' => $perPage,
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()?->can('customers.manage'), 403);

        return view('customers.create');
    }

    public function store(StoreCustomerRequest $request): JsonResponse|RedirectResponse
    {
        $customer = Customer::query()->create($request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Customer profile created.',
                'customer' => $this->serializeCustomer($customer),
            ], 201);
        }

        return redirect()->route('customers.show', $customer)
            ->with('status', 'Customer profile created.');
    }

    public function show(Request $request, Customer $customer): View
    {
        abort_unless($request->user()?->can('customers.view'), 403);

        $perPage = PaginatorHelper::resolvePerPage($request, 10);
        $customer->load(['measurements.template']);
        $customerOrders = $customer->orders()
            ->withCount('items')
            ->paginate($perPage, ['*'], 'orders_page')
            ->withQueryString();
        $templates = MeasurementTemplate::query()
            ->where('is_active', true)
            ->orderBy('garment_name')
            ->get();

        return view('customers.show', [
            'customer' => $customer,
            'customerOrders' => $customerOrders,
            'templates' => $templates,
            'perPage' => $perPage,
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

        if ($request->input('_modal') === 'edit-customer') {
            return redirect()->route('customers.index')
                ->with('status', 'Customer details updated.');
        }

        return redirect()->route('customers.show', $customer)
            ->with('status', 'Customer details updated.');
    }

    public function destroy(Request $request, Customer $customer, CompressedImageService $imageService): RedirectResponse
    {
        abort_unless($request->user()?->can('customers.manage'), 403);

        if ($customer->orders()->exists()) {
            return back()->withErrors([
                'customer' => 'Cannot delete a customer with existing orders.',
            ]);
        }

        $photoPaths = $customer->measurements()
            ->pluck('reference_photos_json')
            ->flatten()
            ->filter()
            ->values()
            ->all();

        $customerName = $customer->name;
        $customer->delete();

        if ($photoPaths !== []) {
            $imageService->deleteMany($photoPaths);
        }

        return redirect()->route('customers.index')
            ->with('status', "Customer {$customerName} deleted.");
    }
}
