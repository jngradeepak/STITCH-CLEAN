<?php

namespace App\Modules\Subscriptions\Models;

use App\Modules\AuthTenant\Services\PlatformSettingsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'price',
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
            'price' => 'decimal:2',
            'price_inr' => 'decimal:2',
            'price_usd' => 'decimal:2',
            'max_branches' => 'integer',
            'max_monthly_orders' => 'integer',
            'whatsapp_api_enabled' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function priceForCurrency(?string $currency = null): float
    {
        $code = strtoupper(trim((string) ($currency ?: app(PlatformSettingsService::class)->saasCurrency())));

        if ($code === 'INR' && (float) $this->price_inr > 0) {
            return (float) $this->price_inr;
        }

        if ($code === 'USD' && (float) $this->price_usd > 0) {
            return (float) $this->price_usd;
        }

        if ($this->price !== null) {
            return (float) $this->price;
        }

        return (float) ((float) $this->price_usd > 0 ? $this->price_usd : $this->price_inr);
    }

    public function razorpayInrAmount(): float
    {
        $saasCurrency = app(PlatformSettingsService::class)->saasCurrency();

        if ($saasCurrency === 'INR') {
            return $this->priceForCurrency('INR');
        }

        return max(0.0, (float) $this->price_inr);
    }

    public function scopeOrderedByPrice(Builder $query, ?string $currency = null): Builder
    {
        $code = strtoupper(trim((string) ($currency ?: app(PlatformSettingsService::class)->saasCurrency())));

        if ($code === 'INR') {
            return $query->orderByRaw('COALESCE(NULLIF(price_inr, 0), price, price_usd) asc');
        }

        if ($code === 'USD') {
            return $query->orderByRaw('COALESCE(NULLIF(price_usd, 0), price, price_inr) asc');
        }

        return $query->orderByRaw('COALESCE(price, NULLIF(price_usd, 0), price_inr) asc');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }
}
