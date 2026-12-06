<?php

namespace App\Modules\OrdersPOS\Models;

use App\Models\User;
use App\Modules\AuthTenant\Models\Branch;
use App\Modules\Customers\Models\Customer;
use App\Modules\OrdersPOS\Enums\OrderStatus;
use App\Modules\PaymentsBilling\Models\Payment;
use App\Support\Tenancy\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'branch_id',
        'customer_id',
        'order_number',
        'order_date',
        'trial_date',
        'delivery_date',
        'is_urgent',
        'subtotal',
        'discount',
        'tax_amount',
        'total_amount',
        'paid_amount',
        'balance_amount',
        'rack_location',
        'status',
        'created_by',
        'assigned_to',
        'assigned_at',
    ];

    protected function casts(): array
    {
        return [
            'order_date' => 'date',
            'trial_date' => 'date',
            'delivery_date' => 'date',
            'assigned_at' => 'datetime',
            'is_urgent' => 'boolean',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'balance_amount' => 'decimal:2',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class)->latest('id');
    }

    public function statusEnum(): OrderStatus
    {
        return OrderStatus::tryFrom($this->status) ?? OrderStatus::BOOKED;
    }

    public function trackingToken(): string
    {
        $payload = "{$this->company_id}:{$this->id}:{$this->order_number}";

        return substr(hash_hmac('sha256', $payload, (string) config('app.key')), 0, 20);
    }

    public function trackingUrl(): string
    {
        return route('orders.public-track', [
            'order' => $this->id,
            'token' => $this->trackingToken(),
        ]);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $sub) use ($term): void {
            $sub->where('order_number', 'like', "%{$term}%")
                ->orWhereHas('customer', function (Builder $customerQuery) use ($term): void {
                    $customerQuery->where('name', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%");
                })
                ->orWhereHas('items', function (Builder $itemQuery) use ($term): void {
                    $itemQuery->where('item_tag_code', 'like', "%{$term}%");
                });
        });
    }
}
