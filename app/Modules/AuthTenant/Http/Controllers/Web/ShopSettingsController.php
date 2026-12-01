<?php

namespace App\Modules\AuthTenant\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\AuthTenant\Http\Requests\UpdateShopRequest;
use App\Modules\AuthTenant\Models\Company;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ShopSettingsController extends Controller
{
    public function edit(TenantContext $tenantContext): View
    {
        $this->authorizeOwnerAccess();

        $company = Company::query()->findOrFail($tenantContext->companyId());

        return view('tenant.shop-settings', [
            'company' => $company,
        ]);
    }

    public function update(UpdateShopRequest $request, TenantContext $tenantContext): RedirectResponse
    {
        $company = Company::query()->findOrFail($tenantContext->companyId());
        $data = $request->validated();
        $data['invoice_prefix'] = strtoupper($data['invoice_prefix']);

        $company->update($data);

        return redirect()->route('tenant.shop.edit')
            ->with('status', 'Shop settings updated successfully.');
    }

    private function authorizeOwnerAccess(): void
    {
        abort_unless(auth()->user()?->can('shop.manage'), 403);
    }
}
