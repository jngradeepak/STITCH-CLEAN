<?php

namespace App\Modules\AuthTenant\Services;

use App\Models\User;
use App\Modules\AuthTenant\Enums\UserRole;
use App\Modules\AuthTenant\Models\Branch;
use App\Modules\AuthTenant\Models\Company;
use App\Modules\AuthTenant\Models\CompanyUser;
use App\Modules\Catalog\Services\DefaultCatalogSeederService;
use App\Modules\Measurements\Services\DefaultTemplateSeederService;
use App\Modules\Subscriptions\Models\Plan;
use App\Modules\Subscriptions\Models\Subscription;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Handles atomic onboarding for a new tailoring/dry-cleaning shop tenant.
 */
class ShopOnboardingService
{
    public function __construct(
        private readonly RoleSeederService $roleSeeder,
        private readonly TenantContext $tenantContext,
        private readonly DefaultTemplateSeederService $templateSeeder,
        private readonly DefaultCatalogSeederService $catalogSeeder,
    ) {}

    /**
     * @param  array{
     *     owner_name: string,
     *     shop_name: string,
     *     email: string,
     *     phone: string,
     *     password: string,
     *     address?: ?string,
     *     branch_name?: ?string,
     *     tax_mode?: string,
     *     gstin?: ?string,
     *     currency?: string,
     *     timezone?: string,
     *     invoice_prefix?: string,
     * }  $data
     * @return array{user: User, company: Company, branch: Branch}
     */
    public function registerShop(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $countryCode = strtoupper(trim((string) ($data['country_code'] ?? '')));
            $countryPreset = $countryCode !== ''
                ? (array) config("stitch_clean.countries.{$countryCode}", [])
                : [];

            $currency = strtoupper(trim((string) ($data['currency'] ?? ($countryPreset['currency'] ?? 'INR'))));
            $defaultPhoneCode = $countryPreset['phone_code'] ?? ($currency === 'INR' ? '91' : '');

            $company = Company::query()->create([
                'name' => $data['shop_name'],
                'slug' => $this->generateUniqueSlug($data['shop_name']),
                'phone' => $data['phone'],
                'phone_country_code' => $data['phone_country_code'] ?? $defaultPhoneCode,
                'address' => $data['address'] ?? null,
                'country_code' => $countryCode !== '' ? $countryCode : null,
                'gstin' => $data['gstin'] ?? null,
                'tax_mode' => $data['tax_mode'] ?? 'non_gst',
                'tax_label' => ($data['tax_label'] ?? null) ?: ($countryPreset['tax_label'] ?? 'GST'),
                'tax_id_label' => ($data['tax_id_label'] ?? null) ?: ($countryPreset['tax_id_label'] ?? 'GSTIN'),
                'default_tax_rate' => $data['default_tax_rate'] ?? ($countryPreset['default_tax_rate'] ?? 5.0),
                'timezone' => ($data['timezone'] ?? null) ?: ($countryPreset['timezone'] ?? 'Asia/Kolkata'),
                'currency' => $currency,
                'invoice_prefix' => strtoupper($data['invoice_prefix'] ?? 'ORD'),
                'status' => 'active',
            ]);

            $branch = Branch::query()->create([
                'company_id' => $company->id,
                'name' => $data['branch_name'] ?? 'Main Branch',
                'address' => $data['address'] ?? null,
                'phone' => $data['phone'],
                'is_default' => true,
                'status' => 'active',
            ]);

            $user = User::query()->create([
                'name' => $data['owner_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'],
                'role_type' => UserRole::SHOP_OWNER->value,
                'status' => 'active',
                'current_company_id' => $company->id,
            ]);

            CompanyUser::query()->create([
                'company_id' => $company->id,
                'branch_id' => $branch->id,
                'user_id' => $user->id,
                'role_name' => UserRole::SHOP_OWNER->value,
                'wage_type' => 'monthly',
                'status' => 'active',
            ]);

            $this->roleSeeder->seedForCompany($company->id);
            $this->templateSeeder->seedForCompany($company->id);
            $this->catalogSeeder->seedForCompany($company->id);
            $this->tenantContext->setCompanyId($company->id);
            $this->tenantContext->setBranchId($branch->id);

            $user->assignRole(UserRole::SHOP_OWNER->value);

            $this->provisionTrialSubscription($company);

            return [
                'user' => $user,
                'company' => $company,
                'branch' => $branch,
            ];
        });
    }

    private function generateUniqueSlug(string $shopName): string
    {
        $base = Str::slug($shopName) ?: 'shop';
        $slug = $base;
        $counter = 1;

        while (Company::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }

    private function provisionTrialSubscription(Company $company): void
    {
        $starterPlan = Plan::query()->where('slug', 'starter-monthly')->first()
            ?? Plan::query()->where('is_active', true)->orderBy('price_inr')->first();

        if ($starterPlan === null) {
            return;
        }

        Subscription::query()->create([
            'company_id' => $company->id,
            'plan_id' => $starterPlan->id,
            'status' => 'trial',
            'starts_at' => now(),
            'ends_at' => now()->addDays(30),
        ]);
    }
}
