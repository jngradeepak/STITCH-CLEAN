<?php

namespace App\Modules\Subscriptions\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'price_inr',
        'price_usd',
        'billing_cycle',
        'max_branches',
        'max_monthly_orders',
        'whatsapp_api_enabled',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price_inr' => 'decimal:2',
            'price_usd' => 'decimal:2',
            'max_branches' => 'integer',
            'max_monthly_orders' => 'integer',
            'whatsapp_api_enabled' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }
}
