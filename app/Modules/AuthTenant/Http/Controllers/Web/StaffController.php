<?php

namespace App\Modules\AuthTenant\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\AuthTenant\Enums\UserRole;
use App\Modules\AuthTenant\Http\Requests\StoreStaffRequest;
use App\Modules\AuthTenant\Models\Branch;
use App\Modules\AuthTenant\Models\CompanyUser;
use App\Modules\AuthTenant\Services\StaffManagementService;
use App\Support\Pagination\PaginatorHelper;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(auth()->user()?->can('staff.manage'), 403);

        $perPage = PaginatorHelper::resolvePerPage($request);

        return view('tenant.staff', [
            'memberships' => CompanyUser::query()->with(['user', 'branch'])->latest()->paginate($perPage)->withQueryString(),
            'branches' => Branch::query()->where('status', 'active')->orderBy('name')->get(),
            'roles' => UserRole::shopAssignable(),
            'perPage' => $perPage,
        ]);
    }

    public function store(StoreStaffRequest $request, TenantContext $tenantContext, StaffManagementService $staffService): RedirectResponse
    {
        $staffService->addStaffMember($tenantContext->companyId(), $request->validated());

        return redirect()->route('tenant.staff.index')
            ->with('status', 'Staff member added successfully.');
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
