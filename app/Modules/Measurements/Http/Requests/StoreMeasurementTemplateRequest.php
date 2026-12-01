<?php

namespace App\Modules\Measurements\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMeasurementTemplateRequest extends FormRequest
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
        return [
            'garment_name' => ['required', 'string', 'max:120'],
            'category' => ['required', Rule::in(['gents', 'ladies', 'ethnic', 'kids', 'alteration', 'other'])],
            'unit' => ['required', Rule::in(['in', 'cm'])],
            'fields' => ['required'],
        ];
    }

    /**
     * @return array<int, string>
     */
    public function parsedFields(): array
    {
        $raw = $this->input('fields');

        if (is_array($raw)) {
            $items = $raw;
        } else {
            $items = preg_split('/[\r\n,]+/', (string) $raw) ?: [];
        }

        return array_values(array_unique(array_filter(array_map(
            static fn ($item): string => trim((string) $item),
            $items
        ))));
    }
}
