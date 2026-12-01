<?php

namespace App\Modules\Measurements\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Customers\Models\Customer;
use App\Modules\Measurements\Http\Requests\StoreCustomerMeasurementRequest;
use App\Modules\Measurements\Models\CustomerMeasurement;
use App\Modules\Measurements\Services\CustomerMeasurementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CustomerMeasurementController extends Controller
{
    public function store(
        StoreCustomerMeasurementRequest $request,
        Customer $customer,
        CustomerMeasurementService $service
    ): RedirectResponse {
        $service->saveForCustomer(
            $customer,
            $request->validated(),
            $request->file('photos', [])
        );

        return redirect()->route('customers.show', $customer)
            ->with('status', 'Measurement profile saved.');
    }

    public function update(
        StoreCustomerMeasurementRequest $request,
        Customer $customer,
        CustomerMeasurement $measurement,
        CustomerMeasurementService $service
    ): RedirectResponse {
        abort_unless((int) $measurement->customer_id === (int) $customer->id, 404);

        $service->updateMeasurement(
            $measurement,
            $request->validated(),
            $request->file('photos', [])
        );

        return redirect()->route('customers.show', $customer)
            ->with('status', 'Measurement profile updated.');
    }

    public function destroy(
        Request $request,
        Customer $customer,
        CustomerMeasurement $measurement,
        CustomerMeasurementService $service
    ): RedirectResponse {
        abort_unless($request->user()?->can('measurements.manage'), 403);
        abort_unless((int) $measurement->customer_id === (int) $customer->id, 404);

        $service->deleteMeasurement($measurement);

        return redirect()->route('customers.show', $customer)
            ->with('status', 'Measurement profile deleted.');
    }
}
