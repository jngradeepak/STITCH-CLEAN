<?php

namespace App\Modules\Measurements\Models;

use App\Modules\Customers\Models\Customer;
use App\Support\Tenancy\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerMeasurement extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'customer_id',
        'template_id',
        'profile_label',
        'measurements_json',
        'unit',
        'notes',
        'reference_photos_json',
    ];

    protected function casts(): array
    {
        return [
            'measurements_json' => 'array',
            'reference_photos_json' => 'array',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(MeasurementTemplate::class, 'template_id');
    }

    /**
     * Produces an immutable snapshot payload for order booking items.
     *
     * @return array<string, mixed>
     */
    public function toOrderSnapshot(): array
    {
        return [
            'measurement_id' => $this->id,
            'template_id' => $this->template_id,
            'garment_name' => $this->template?->garment_name,
            'profile_label' => $this->profile_label,
            'unit' => $this->unit,
            'values' => $this->measurements_json ?? [],
            'notes' => $this->notes,
            'captured_at' => now()->toIso8601String(),
        ];
    }
}
