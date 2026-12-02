<?php

namespace App\Modules\Customers\Models;

use App\Modules\Measurements\Models\CustomerMeasurement;
use App\Modules\OrdersPOS\Models\Order;
use App\Support\Tenancy\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'name',
        'phone',
        'alternate_phone',
        'email',
        'address',
        'notes',
        'total_orders',
    ];

    protected function casts(): array
    {
        return [
            'total_orders' => 'integer',
        ];
    }

    public function measurements(): HasMany
    {
        return $this->hasMany(CustomerMeasurement::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->latest('id');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $sub) use ($term): void {
            $sub->where('phone', 'like', "%{$term}%")
                ->orWhere('alternate_phone', 'like', "%{$term}%")
                ->orWhere('name', 'like', "%{$term}%");
        });
    }
}
