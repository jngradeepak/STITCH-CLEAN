<?php

namespace App\Modules\Measurements\Models;

use App\Support\Tenancy\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MeasurementTemplate extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'garment_name',
        'category',
        'fields_json',
        'unit',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'fields_json' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
