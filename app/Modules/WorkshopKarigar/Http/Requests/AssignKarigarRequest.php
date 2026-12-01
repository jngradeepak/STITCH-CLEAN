<?php

namespace App\Modules\WorkshopKarigar\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignKarigarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('wages.manage') || $this->user()?->can('orders.update_status');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'karigar_id' => ['required', 'integer', 'exists:users,id'],
            'stage' => ['required', Rule::in(['cutting', 'stitching', 'washing', 'stain_treatment', 'ironing', 'finishing'])],
            'wage_amount' => ['nullable', 'numeric', 'min:0', 'max:999999'],
        ];
    }
}
