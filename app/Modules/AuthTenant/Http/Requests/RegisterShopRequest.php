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
        $currencies = array_keys((array) config('stitch_clean.currencies', ['INR' => 'INR', 'USD' => 'USD']));

        return [
            'owner_name' => ['required', 'string', 'max:120'],
            'shop_name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:25', 'unique:users,phone'],
            'phone_country_code' => ['nullable', 'string', 'max:10', 'regex:/^[0-9]*$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'address' => ['nullable', 'string', 'max:500'],
            'country_code' => ['nullable', 'string', 'max:5'],
            'branch_name' => ['nullable', 'string', 'max:120'],
            'tax_mode' => ['nullable', Rule::in(['non_gst', 'gst'])],
            'tax_label' => ['nullable', 'string', 'max:30'],
            'tax_id_label' => ['nullable', 'string', 'max:30'],
            'default_tax_rate' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'gstin' => ['nullable', 'string', 'max:30'],
            'currency' => ['nullable', Rule::in($currencies)],
            'timezone' => ['nullable', 'string', 'timezone:all'],
            'invoice_prefix' => ['nullable', 'string', 'alpha_num', 'max:10'],
        ];
    }
}
