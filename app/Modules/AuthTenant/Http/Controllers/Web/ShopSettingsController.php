<?php

namespace App\Modules\AuthTenant\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\AuthTenant\Http\Requests\UpdateShopRequest;
use App\Modules\AuthTenant\Models\Company;
use App\Support\Media\CompressedImageService;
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
            'countries' => config('stitch_clean.countries', []),
            'currencies' => config('stitch_clean.currencies', []),
            'timezones' => \DateTimeZone::listIdentifiers(),
        ]);
    }

    public function update(
        UpdateShopRequest $request,
        TenantContext $tenantContext,
        CompressedImageService $imageService
    ): RedirectResponse {
        $company = Company::query()->findOrFail($tenantContext->companyId());
        $data = $request->validated();
        unset($data['logo']);
        $data['invoice_prefix'] = strtoupper($data['invoice_prefix']);

        if ($request->hasFile('logo')) {
            $stored = $imageService->storeMany($company->id, 'logos', [$request->file('logo')], 400, 85);
            if ($stored !== []) {
                if (! empty($company->logo_path)) {
                    $imageService->deleteMany([$company->logo_path]);
                }
                $data['logo_path'] = $stored[0];
            }
        }

        $company->update($data);

        return redirect()->route('tenant.shop.edit')
            ->with('status', 'Shop settings updated successfully.');
    }

    private function authorizeOwnerAccess(): void
    {
        abort_unless(auth()->user()?->can('shop.manage'), 403);
    }
}
