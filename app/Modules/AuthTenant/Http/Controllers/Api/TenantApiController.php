<?php

namespace App\Modules\AuthTenant\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\AuthTenant\Http\Requests\StoreBranchRequest;
use App\Modules\AuthTenant\Http\Requests\StoreStaffRequest;
use App\Modules\AuthTenant\Http\Requests\UpdateShopRequest;
use App\Modules\AuthTenant\Models\Branch;
use App\Modules\AuthTenant\Models\Company;
use App\Modules\AuthTenant\Models\CompanyUser;
use App\Modules\AuthTenant\Services\StaffManagementService;
use App\Modules\Subscriptions\Services\SubscriptionService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;

class TenantApiController extends Controller
{
    public function showShop(TenantContext $tenantContext): JsonResponse
    {
        $company = Company::query()
            ->with(['branches', 'activeSubscription.plan'])
            ->findOrFail($tenantContext->companyId());

        return response()->json(['company' => $company]);
    }

    public function updateShop(UpdateShopRequest $request, TenantContext $tenantContext): JsonResponse
    {
        $company = Company::query()->findOrFail($tenantContext->companyId());
        $data = $request->validated();
        $data['invoice_prefix'] = strtoupper($data['invoice_prefix']);
        $company->update($data);

        return response()->json(['company' => $company]);
    }

    public function listBranches(): JsonResponse
    {
        abort_unless(auth()->user()?->can('branches.manage'), 403);

        return response()->json([
            'branches' => Branch::query()->orderByDesc('is_default')->orderBy('name')->get(),
        ]);
    }

    public function storeBranch(
        StoreBranchRequest $request,
        TenantContext $tenantContext,
        SubscriptionService $subscriptionService
    ): JsonResponse {
        $company = Company::query()->with('activeSubscription.plan')->findOrFail($tenantContext->companyId());
        $maxBranches = $subscriptionService->isSelfHosted()
            ? null
            : $company->activeSubscription?->plan?->max_branches;

        if ($maxBranches !== null && Branch::query()->count() >= $maxBranches) {
            return response()->json([
                'message' => "Your current plan allows up to {$maxBranches} branch(es).",
            ], 422);
        }

        $branch = Branch::query()->create([
            'name' => $request->string('name')->toString(),
            'phone' => $request->input('phone'),
            'address' => $request->input('address'),
            'is_default' => false,
            'status' => 'active',
        ]);

        return response()->json(['branch' => $branch], 201);
    }

    public function listStaff(): JsonResponse
    {
        abort_unless(auth()->user()?->can('staff.manage'), 403);

        return response()->json([
            'staff' => CompanyUser::query()->with(['user', 'branch'])->latest()->get(),
        ]);
    }

    public function storeStaff(StoreStaffRequest $request, TenantContext $tenantContext, StaffManagementService $staffService): JsonResponse
    {
        $membership = $staffService->addStaffMember($tenantContext->companyId(), $request->validated());

        return response()->json(['staff' => $membership], 201);
    }
}
