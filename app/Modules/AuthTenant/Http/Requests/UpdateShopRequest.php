<?php

namespace App\Modules\AuthTenant\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShopRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('shop.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:25'],
            'address' => ['nullable', 'string', 'max:500'],
            'gstin' => ['nullable', 'string', 'max:30'],
            'tax_mode' => ['required', Rule::in(['non_gst', 'gst'])],
            'currency' => ['required', Rule::in(['INR', 'USD', 'AED', 'GBP'])],
            'timezone' => ['required', 'string', 'timezone:all'],
            'invoice_prefix' => ['required', 'string', 'alpha_num', 'max:10'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ];
    }
}
