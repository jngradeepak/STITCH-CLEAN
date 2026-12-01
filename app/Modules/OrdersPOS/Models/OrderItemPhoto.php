<?php

namespace App\Modules\OrdersPOS\Models;

use App\Support\Tenancy\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItemPhoto extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'order_item_id',
        'photo_type',
        'file_path',
        'uploaded_by',
    ];

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }
}
