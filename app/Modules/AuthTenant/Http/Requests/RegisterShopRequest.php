<?php

namespace App\Modules\AuthTenant\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterShopRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'owner_name' => ['required', 'string', 'max:120'],
            'shop_name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:25'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'address' => ['nullable', 'string', 'max:500'],
            'branch_name' => ['nullable', 'string', 'max:120'],
            'tax_mode' => ['nullable', Rule::in(['non_gst', 'gst'])],
            'gstin' => ['nullable', 'string', 'max:30'],
            'currency' => ['nullable', Rule::in(['INR', 'USD', 'AED', 'GBP'])],
            'invoice_prefix' => ['nullable', 'string', 'alpha_num', 'max:10'],
        ];
    }
}
