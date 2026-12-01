<?php

namespace App\Modules\Measurements\Http\Requests;

use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerMeasurementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('measurements.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = app(TenantContext::class)->companyId();

        return [
            'template_id' => [
                'nullable',
                'integer',
                Rule::exists('measurement_templates', 'id')->where('company_id', $companyId),
            ],
            'profile_label' => ['required', 'string', 'max:80'],
            'unit' => ['required', Rule::in(['in', 'cm'])],
            'measurements' => ['required', 'array', 'min:1'],
            'measurements.*' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => ['image', 'max:5120'],
        ];
    }
}
