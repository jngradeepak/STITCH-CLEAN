<?php

namespace App\Modules\AuthTenant\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\AuthTenant\Enums\UserRole;
use App\Modules\AuthTenant\Http\Requests\StoreStaffRequest;
use App\Modules\AuthTenant\Http\Requests\UpdateStaffRequest;
use App\Modules\AuthTenant\Models\Branch;
use App\Modules\AuthTenant\Models\Company;
use App\Modules\AuthTenant\Models\CompanyUser;
use App\Modules\AuthTenant\Services\StaffManagementService;
use App\Support\Pagination\PaginatorHelper;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(Request $request, TenantContext $tenantContext): View
    {
        abort_unless(auth()->user()?->can('staff.manage'), 403);

        $perPage = PaginatorHelper::resolvePerPage($request);

        return view('tenant.staff', [
            'memberships' => CompanyUser::query()->with(['user', 'branch'])->latest()->paginate($perPage)->withQueryString(),
            'branches' => Branch::query()->where('status', 'active')->orderBy('name')->get(),
            'roles' => UserRole::shopAssignable(),
            'currency' => Company::query()->whereKey($tenantContext->companyId())->value('currency') ?? 'INR',
            'perPage' => $perPage,
        ]);
    }

    public function store(StoreStaffRequest $request, TenantContext $tenantContext, StaffManagementService $staffService): RedirectResponse
    {
        $staffService->addStaffMember($tenantContext->companyId(), $request->validated());

        return redirect()->route('tenant.staff.index')
            ->with('status', 'Staff member added successfully.');
    }

    public function update(
        UpdateStaffRequest $request,
        CompanyUser $membership,
        StaffManagementService $staffService
    ): RedirectResponse {
        $validated = $request->validated();

        if (
            $membership->role_name === UserRole::SHOP_OWNER->value
            && $validated['role_name'] !== UserRole::SHOP_OWNER->value
        ) {
            $otherActiveOwners = CompanyUser::query()
                ->where('id', '!=', $membership->id)
                ->where('role_name', UserRole::SHOP_OWNER->value)
                ->where('status', 'active')
                ->exists();

            if (! $otherActiveOwners) {
                return back()->withInput()->withErrors([
                    'role_name' => 'At least one active Shop Owner is required for the shop.',
                ]);
            }
        }

        $isSelf = (int) $membership->user_id === (int) auth()->id();
        $staffService->updateStaffMember($membership, $validated);

        if ($isSelf && ! $request->user()?->fresh()?->can('staff.manage')) {
            return redirect()->route('dashboard')
                ->with('status', 'Your profile and role were updated.');
        }

        return redirect()->route('tenant.staff.index')
            ->with('status', 'Staff member updated successfully.');
    }

    public function toggleStatus(CompanyUser $membership, StaffManagementService $staffService): RedirectResponse
    {
        abort_unless(auth()->user()?->can('staff.manage'), 403);

        if ((int) $membership->user_id === (int) auth()->id()) {
            return back()->withErrors(['staff' => 'You cannot deactivate your own active account.']);
        }

        $updated = $staffService->toggleStatus($membership);

        return back()->with('status', "Member status updated to {$updated->status}.");
    }
}
