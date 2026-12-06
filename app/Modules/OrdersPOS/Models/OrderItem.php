<?php

namespace App\Modules\OrdersPOS\Models;

use App\Modules\Catalog\Models\Service;
use App\Modules\WorkshopKarigar\Models\KarigarAssignment;
use App\Support\Tenancy\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'order_id',
        'service_id',
        'item_tag_code',
        'garment_name',
        'service_type',
        'quantity',
        'unit_price',
        'addon_price',
        'total_price',
        'measurement_snapshot_json',
        'color_brand',
        'stain_notes',
        'instructions',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'addon_price' => 'decimal:2',
            'total_price' => 'decimal:2',
            'measurement_snapshot_json' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(OrderItemPhoto::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(KarigarAssignment::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class)->latest('id');
    }
}
