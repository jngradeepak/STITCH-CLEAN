<?php

namespace App\Modules\Measurements\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Customers\Models\Customer;
use App\Modules\Measurements\Http\Requests\StoreCustomerMeasurementRequest;
use App\Modules\Measurements\Http\Requests\StoreMeasurementTemplateRequest;
use App\Modules\Measurements\Models\MeasurementTemplate;
use App\Modules\Measurements\Services\CustomerMeasurementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MeasurementApiController extends Controller
{
    public function templates(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('measurements.manage') || $request->user()?->can('orders.create'), 403);

        return response()->json([
            'templates' => MeasurementTemplate::query()->where('is_active', true)->orderBy('garment_name')->get(),
        ]);
    }

    public function storeTemplate(StoreMeasurementTemplateRequest $request): JsonResponse
    {
        $fields = $request->parsedFields();

        if ($fields === []) {
            return response()->json(['message' => 'Please enter at least one measurement field.'], 422);
        }

        $template = MeasurementTemplate::query()->create([
            'garment_name' => $request->string('garment_name')->toString(),
            'category' => $request->string('category')->toString(),
            'unit' => $request->string('unit')->toString(),
            'fields_json' => $fields,
            'is_active' => true,
        ]);

        return response()->json(['template' => $template], 201);
    }

    public function customerMeasurements(Request $request, Customer $customer): JsonResponse
    {
        abort_unless($request->user()?->can('customers.view'), 403);

        return response()->json([
            'measurements' => $customer->measurements()->with('template')->latest()->get(),
        ]);
    }

    public function storeCustomerMeasurement(
        StoreCustomerMeasurementRequest $request,
        Customer $customer,
        CustomerMeasurementService $service
    ): JsonResponse {
        $measurement = $service->saveForCustomer(
            $customer,
            $request->validated(),
            $request->file('photos', [])
        );

        return response()->json([
            'measurement' => $measurement->load('template'),
        ], 201);
    }
}
