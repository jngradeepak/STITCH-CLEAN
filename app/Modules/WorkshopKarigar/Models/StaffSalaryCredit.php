<?php

namespace App\Modules\WorkshopKarigar\Models;

use App\Models\User;
use App\Support\Tenancy\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffSalaryCredit extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'user_id',
        'salary_month',
        'base_salary',
        'working_days',
        'absent_days',
        'deduction_amount',
        'amount',
        'notes',
        'credited_by',
        'credited_at',
    ];

    protected function casts(): array
    {
        return [
            'base_salary' => 'decimal:2',
            'working_days' => 'integer',
            'absent_days' => 'decimal:2',
            'deduction_amount' => 'decimal:2',
            'amount' => 'decimal:2',
            'credited_at' => 'datetime',
        ];
    }

    public function staffUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function creditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'credited_by');
    }
}
