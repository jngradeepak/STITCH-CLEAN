<?php

namespace App\Modules\AuthTenant\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\AuthTenant\Models\Branch;
use App\Modules\AuthTenant\Models\Company;
use App\Modules\AuthTenant\Models\CompanyUser;
use App\Modules\Customers\Models\Customer;
use App\Modules\OrdersPOS\Enums\OrderStatus;
use App\Modules\OrdersPOS\Models\Order;
use App\Support\Tenancy\TenantContext;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(TenantContext $tenantContext): View
    {
        $company = Company::query()
            ->with(['activeSubscription.plan'])
            ->findOrFail($tenantContext->companyId());

        $activeBranch = $tenantContext->branchId()
            ? Branch::query()->find($tenantContext->branchId())
            : Branch::query()->where('is_default', true)->first();

        return view('dashboard.index', [
            'company' => $company,
            'activeBranch' => $activeBranch,
            'branchCount' => Branch::query()->count(),
            'staffCount' => CompanyUser::query()->where('status', 'active')->count(),
            'customerCount' => Customer::query()->count(),
            'activeOrdersCount' => Order::query()
                ->whereNotIn('status', [OrderStatus::DELIVERED->value, OrderStatus::CANCELLED->value])
                ->count(),
            'dueBalanceTotal' => (float) Order::query()
                ->whereNot('status', OrderStatus::CANCELLED->value)
                ->sum('balance_amount'),
        ]);
    }
}
