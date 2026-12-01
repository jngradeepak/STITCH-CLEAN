<?php

namespace App\Support\Tenancy\Scopes;

use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Enforces strict company_id isolation across tenant-owned Eloquent queries.
 */
class CompanyScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $tenant = app(TenantContext::class);

        if ($tenant->hasCompany()) {
            $builder->where($model->qualifyColumn('company_id'), $tenant->companyId());
        }
    }
}
