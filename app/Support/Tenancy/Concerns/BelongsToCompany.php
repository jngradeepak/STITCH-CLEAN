<?php

namespace App\Support\Tenancy\Concerns;

use App\Modules\AuthTenant\Models\Company;
use App\Support\Tenancy\Scopes\CompanyScope;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Automatically scopes queries and populates company_id on tenant-owned models.
 */
trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope(new CompanyScope());

        static::creating(function (Model $model): void {
            if (empty($model->getAttribute('company_id'))) {
                $companyId = app(TenantContext::class)->companyId();
                if ($companyId !== null) {
                    $model->setAttribute('company_id', $companyId);
                }
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
