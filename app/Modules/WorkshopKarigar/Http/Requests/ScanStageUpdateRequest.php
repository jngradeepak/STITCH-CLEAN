<?php

namespace App\Modules\WorkshopKarigar\Http\Requests;

use App\Modules\OrdersPOS\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ScanStageUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('workshop.update') || $this->user()?->can('orders.update_status');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:60'],
            'status' => ['required', Rule::enum(OrderStatus::class)],
        ];
    }
}
