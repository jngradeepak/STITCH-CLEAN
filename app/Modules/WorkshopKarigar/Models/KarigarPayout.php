<?php

namespace App\Modules\WorkshopKarigar\Models;

use App\Models\User;
use App\Support\Tenancy\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KarigarPayout extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'karigar_id',
        'amount',
        'payment_mode',
        'notes',
        'paid_at',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function karigar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'karigar_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
