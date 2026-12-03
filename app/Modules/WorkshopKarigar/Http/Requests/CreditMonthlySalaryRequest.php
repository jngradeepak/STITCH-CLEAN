<?php

namespace App\Modules\WorkshopKarigar\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreditMonthlySalaryRequest extends FormRequest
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
            'salary_month' => ['required', 'date_format:Y-m'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'absent_days' => ['nullable', 'numeric', 'min:0', 'max:31'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
