<?php

namespace App\Modules\OrdersPOS\Http\Requests;

use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('orders.create') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = app(TenantContext::class)->companyId();

        return [
            'customer_id' => [
                'nullable',
                'integer',
                Rule::exists('customers', 'id')->where('company_id', $companyId),
            ],
            'customer_name' => ['required_without:customer_id', 'nullable', 'string', 'max:120'],
            'customer_phone' => ['required_without:customer_id', 'nullable', 'string', 'max:25'],
            'branch_id' => [
                'nullable',
                'integer',
                Rule::exists('branches', 'id')->where('company_id', $companyId),
            ],
            'order_date' => ['nullable', 'date'],
            'trial_date' => ['nullable', 'date'],
            'delivery_date' => ['nullable', 'date'],
            'is_urgent' => ['nullable', 'boolean'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'advance_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_mode' => ['nullable', Rule::in(['cash', 'upi', 'card', 'bank'])],
            'transaction_ref' => ['nullable', 'string', 'max:100'],
            'rack_location' => ['nullable', 'string', 'max:50'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.service_id' => [
                'nullable',
                'integer',
                Rule::exists('services', 'id')->where('company_id', $companyId),
            ],
            'items.*.customer_measurement_id' => [
                'nullable',
                'integer',
                Rule::exists('customer_measurements', 'id')->where('company_id', $companyId),
            ],
            'items.*.garment_name' => ['required_without:items.*.service_id', 'nullable', 'string', 'max:150'],
            'items.*.service_type' => ['nullable', Rule::in(['tailoring', 'dry_clean', 'alteration'])],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:500'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.addon_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.color_brand' => ['nullable', 'string', 'max:120'],
            'items.*.stain_notes' => ['nullable', 'string', 'max:500'],
            'items.*.instructions' => ['nullable', 'string', 'max:1000'],
            'items.*.photo_type' => ['nullable', Rule::in(['design', 'fabric', 'stain_before', 'finished'])],
            'items.*.photos' => ['nullable', 'array', 'max:4'],
            'items.*.photos.*' => ['image', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'customer_id' => 'customer',
            'customer_name' => 'walk-in customer name',
            'customer_phone' => 'walk-in mobile number',
            'branch_id' => 'branch',
            'trial_date' => 'trial date',
            'delivery_date' => 'delivery date',
            'discount' => 'discount',
            'tax_rate' => 'tax rate',
            'advance_amount' => 'advance payment',
            'payment_mode' => 'payment mode',
            'transaction_ref' => 'transaction reference',
            'rack_location' => 'rack / bin location',
            'items' => 'order items',
            'items.*.service_id' => 'service',
            'items.*.garment_name' => 'garment name',
            'items.*.quantity' => 'quantity',
            'items.*.unit_price' => 'unit rate',
            'items.*.addon_price' => 'add-on charge',
            'items.*.photos' => 'item photos',
            'items.*.photos.*' => 'item photo',
        ];
    }
}
