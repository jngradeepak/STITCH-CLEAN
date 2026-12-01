<?php

namespace App\Modules\WorkshopKarigar\Models;

use App\Models\User;
use App\Modules\OrdersPOS\Models\OrderItem;
use App\Support\Tenancy\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KarigarAssignment extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'order_item_id',
        'karigar_id',
        'stage',
        'wage_amount',
        'status',
        'assigned_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'wage_amount' => 'decimal:2',
            'assigned_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function karigar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'karigar_id');
    }
}
