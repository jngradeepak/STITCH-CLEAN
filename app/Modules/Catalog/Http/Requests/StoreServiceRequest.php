<?php

namespace App\Modules\Catalog\Http\Requests;

use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('catalog.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = app(TenantContext::class)->companyId();

        return [
            'category_id' => [
                'required',
                'integer',
                Rule::exists('service_categories', 'id')->where('company_id', $companyId),
            ],
            'name' => ['required', 'string', 'max:150'],
            'base_price' => ['required', 'numeric', 'min:0', 'max:999999'],
            'urgent_price' => ['required', 'numeric', 'min:0', 'max:999999'],
            'default_karigar_wage' => ['required', 'numeric', 'min:0', 'max:999999'],
            'turnaround_days' => ['required', 'integer', 'min:0', 'max:180'],
        ];
    }
}
