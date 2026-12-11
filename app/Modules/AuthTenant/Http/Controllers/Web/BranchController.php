<?php

namespace App\Modules\AuthTenant\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\AuthTenant\Http\Requests\StoreBranchRequest;
use App\Modules\AuthTenant\Models\Branch;
use App\Modules\AuthTenant\Models\Company;
use App\Modules\AuthTenant\Models\CompanyUser;
use App\Modules\Subscriptions\Services\SubscriptionService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function index(TenantContext $tenantContext): View
    {
        abort_unless(auth()->user()?->can('branches.manage'), 403);

        return view('tenant.branches', [
            'branches' => Branch::query()->orderByDesc('is_default')->orderBy('name')->get(),
            'activeBranchId' => $tenantContext->branchId(),
            'company' => Company::query()->with('activeSubscription.plan')->findOrFail($tenantContext->companyId()),
        ]);
    }

    public function store(
        StoreBranchRequest $request,
        TenantContext $tenantContext,
        SubscriptionService $subscriptionService
    ): RedirectResponse {
        $company = Company::query()->with('activeSubscription.plan')->findOrFail($tenantContext->companyId());
        $maxBranches = $subscriptionService->isSelfHosted()
            ? null
            : $company->activeSubscription?->plan?->max_branches;

        if ($maxBranches !== null && Branch::query()->count() >= $maxBranches) {
            return redirect()->route('tenant.branches.index')
                ->withErrors(['name' => "Your current plan allows up to {$maxBranches} branch(es)."]);
        }

        Branch::query()->create([
            'name' => $request->string('name')->toString(),
            'phone' => $request->input('phone'),
            'address' => $request->input('address'),
            'is_default' => false,
            'status' => 'active',
        ]);

        return redirect()->route('tenant.branches.index')
            ->with('status', 'Branch added successfully.');
    }

    public function switch(Branch $branch, TenantContext $tenantContext): RedirectResponse
    {
        CompanyUser::query()
            ->where('user_id', auth()->id())
            ->where('company_id', $tenantContext->companyId())
            ->update(['branch_id' => $branch->id]);

        return back()->with('status', "Switched active branch to {$branch->name}.");
    }
}
