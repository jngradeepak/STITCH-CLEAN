<?php

namespace App\Modules\WorkshopKarigar\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordKarigarPayoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('wages.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'karigar_id' => ['required', 'integer', 'exists:users,id'],
            'amount' => ['required', 'numeric', 'min:1', 'max:9999999'],
            'payment_mode' => ['required', Rule::in(['cash', 'upi', 'bank'])],
            'paid_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
