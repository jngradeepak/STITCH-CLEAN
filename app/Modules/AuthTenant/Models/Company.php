<?php

namespace App\Modules\AuthTenant\Models;

use App\Models\User;
use App\Modules\OrdersPOS\Models\Order;
use App\Modules\Subscriptions\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Company extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'logo_path',
        'phone',
        'phone_country_code',
        'address',
        'country_code',
        'gstin',
        'tax_mode',
        'tax_label',
        'tax_id_label',
        'default_tax_rate',
        'timezone',
        'currency',
        'invoice_prefix',
        'status',
    ];

    public function taxEnabled(): bool
    {
        return $this->tax_mode === 'gst';
    }

    public function taxLabel(): string
    {
        $label = trim((string) ($this->tax_label ?? ''));

        return $label !== '' ? $label : 'GST';
    }

    public function taxIdLabel(): string
    {
        $label = trim((string) ($this->tax_id_label ?? ''));

        return $label !== '' ? $label : 'GSTIN';
    }

    public function defaultTaxRate(): float
    {
        return $this->default_tax_rate !== null ? (float) $this->default_tax_rate : 5.0;
    }

    /**
     * Normalizes local or international customer phone numbers for WhatsApp URLs and API calls.
     */
    public function normalizeWhatsAppPhone(?string $rawPhone): ?string
    {
        $trimmed = trim((string) ($rawPhone ?? ''));
        if ($trimmed === '') {
            return null;
        }

        $hasExplicitIntlPrefix = str_starts_with($trimmed, '+') || str_starts_with($trimmed, '00');
        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';

        if ($digits === '') {
            return null;
        }

        if ($hasExplicitIntlPrefix) {
            return str_starts_with($trimmed, '00') ? substr($digits, 2) : $digits;
        }

        $countryCode = preg_replace('/\D+/', '', (string) ($this->phone_country_code ?? '')) ?? '';
        if ($countryCode === '' && $this->phone_country_code === null && $this->currency === 'INR') {
            $countryCode = '91';
        }

        if ($countryCode === '') {
            return ltrim($digits, '0') ?: $digits;
        }

        $localDigits = ltrim($digits, '0');
        if ($localDigits === '') {
            return null;
        }

        if (! str_starts_with($localDigits, $countryCode) || (strlen($localDigits) <= 10 && strlen($countryCode.$localDigits) >= 11)) {
            return $countryCode.$localDigits;
        }

        return $localDigits;
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'company_users')
            ->withPivot(['branch_id', 'role_name', 'wage_type', 'monthly_salary', 'status'])
            ->withTimestamps();
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->latestOfMany();
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
