<?php

namespace App\Modules\AuthTenant\Models;

use App\Models\User;
use App\Support\Tenancy\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyUser extends Model
{
    use BelongsToCompany;

    protected $table = 'company_users';

    protected $fillable = [
        'company_id',
        'branch_id',
        'user_id',
        'role_name',
        'wage_type',
        'monthly_salary',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'monthly_salary' => 'decimal:2',
        ];
    }

    public function isMonthly(): bool
    {
        return $this->wage_type === 'monthly';
    }

    public function wageLabel(): string
    {
        return $this->wage_type === 'piece_rate' ? 'Per Piece' : 'Monthly';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
