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
        $currencies = array_keys((array) config('stitch_clean.currencies', ['INR' => 'INR', 'USD' => 'USD']));

        return [
            'name' => ['required', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:25'],
            'phone_country_code' => ['nullable', 'string', 'max:10', 'regex:/^[0-9]*$/'],
            'address' => ['nullable', 'string', 'max:500'],
            'country_code' => ['nullable', 'string', 'max:5'],
            'gstin' => ['nullable', 'string', 'max:30'],
            'tax_mode' => ['required', Rule::in(['non_gst', 'gst'])],
            'tax_label' => ['nullable', 'string', 'max:30'],
            'tax_id_label' => ['nullable', 'string', 'max:30'],
            'default_tax_rate' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'currency' => ['required', Rule::in($currencies)],
            'timezone' => ['required', 'string', 'timezone:all'],
            'invoice_prefix' => ['required', 'string', 'alpha_num', 'max:10'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ];
    }
}
