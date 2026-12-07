<?php

namespace App\Modules\AuthTenant\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\AuthTenant\Models\Company;
use App\Modules\AuthTenant\Services\PlatformSettingsService;
use App\Modules\OrdersPOS\Models\Order;
use App\Modules\Subscriptions\Models\Plan;
use App\Modules\Subscriptions\Models\SaasPayment;
use App\Modules\Subscriptions\Models\Subscription;
use App\Modules\Subscriptions\Services\SubscriptionService;
use App\Support\Pagination\PaginatorHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Platform-level Super Admin console for managing SaaS tenants, plans, and billing.
 */
class SuperAdminController extends Controller
{
    public function dashboard(): View
    {
        $totalShops = Company::query()->count();
        $activeShops = Company::query()->where('status', 'active')->count();
        $suspendedShops = Company::query()->where('status', 'suspended')->count();
        $totalOrders = Order::withoutGlobalScopes()->count();
        $activeSubscriptions = Subscription::query()->whereIn('status', ['active', 'trial'])->count();

        $revenueInr = (float) SaasPayment::query()
            ->where('status', 'captured')
            ->where('currency', 'INR')
            ->sum('amount');

        $revenueUsd = (float) SaasPayment::query()
            ->where('status', 'captured')
            ->where('currency', 'USD')
            ->sum('amount');

        return view('admin.dashboard', [
            'totalShops' => $totalShops,
            'activeShops' => $activeShops,
            'suspendedShops' => $suspendedShops,
            'totalOrders' => $totalOrders,
            'activeSubscriptions' => $activeSubscriptions,
            'revenueInr' => $revenueInr,
            'revenueUsd' => $revenueUsd,
            'recentShops' => Company::query()
                ->with('activeSubscription.plan')
                ->withCount(['branches', 'orders'])
                ->latest('id')
                ->limit(6)
                ->get(),
            'recentPayments' => SaasPayment::query()
                ->with(['company', 'subscription.plan'])
                ->latest('id')
                ->limit(6)
                ->get(),
        ]);
    }

    public function tenants(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $statusFilter = $request->string('status')->toString();
        $perPage = PaginatorHelper::resolvePerPage($request);

        $companies = Company::query()
            ->with('activeSubscription.plan')
            ->withCount(['branches', 'users', 'orders'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.tenants', [
            'companies' => $companies,
            'plans' => Plan::query()->where('is_active', true)->orderBy('price_inr')->get(),
            'search' => $search,
            'statusFilter' => $statusFilter,
            'perPage' => $perPage,
        ]);
    }

    public function toggleTenantStatus(Company $company): RedirectResponse
    {
        $nextStatus = $company->status === 'active' ? 'suspended' : 'active';
        $company->update(['status' => $nextStatus]);

        return back()->with('status', "{$company->name} status updated to {$nextStatus}.");
    }

    public function assignTenantPlan(
        Request $request,
        Company $company,
        SubscriptionService $subscriptionService
    ): RedirectResponse {
        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'currency' => ['required', Rule::in(['INR', 'USD'])],
            'transaction_id' => ['nullable', 'string', 'max:120'],
        ]);

        $plan = Plan::query()->findOrFail($validated['plan_id']);
        $subscriptionService->activatePlan(
            $company,
            $plan,
            'manual',
            ($validated['transaction_id'] ?? null) ?: null,
            $validated['currency']
        );

        return back()->with('status', "Assigned {$plan->name} to {$company->name}.");
    }

    public function plans(): View
    {
        return view('admin.plans', [
            'plans' => Plan::query()->withCount('subscriptions')->orderBy('price_inr')->get(),
        ]);
    }

    public function storePlan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', 'unique:plans,slug'],
            'price_inr' => ['required', 'numeric', 'min:0'],
            'price_usd' => ['required', 'numeric', 'min:0'],
            'billing_cycle' => ['required', Rule::in(['monthly', 'annual'])],
            'max_branches' => ['required', 'integer', 'min:1', 'max:500'],
            'max_monthly_orders' => ['nullable', 'integer', 'min:1'],
            'whatsapp_api_enabled' => ['nullable', 'boolean'],
        ]);

        $slug = ! empty($validated['slug'])
            ? Str::slug($validated['slug'])
            : Str::slug($validated['name'].'-'.$validated['billing_cycle']);

        if (Plan::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        Plan::query()->create([
            'name' => $validated['name'],
            'slug' => $slug,
            'price_inr' => $validated['price_inr'],
            'price_usd' => $validated['price_usd'],
            'billing_cycle' => $validated['billing_cycle'],
            'max_branches' => $validated['max_branches'],
            'max_monthly_orders' => $validated['max_monthly_orders'] ?? null,
            'whatsapp_api_enabled' => (bool) ($validated['whatsapp_api_enabled'] ?? false),
            'is_active' => true,
        ]);

        return redirect()->route('admin.plans.index')
            ->with('status', 'Subscription plan created.');
    }

    public function togglePlan(Plan $plan): RedirectResponse
    {
        $plan->update(['is_active' => ! $plan->is_active]);

        return back()->with('status', "{$plan->name} is now ".($plan->is_active ? 'active' : 'inactive').'.');
    }

    public function payments(Request $request): View
    {
        $perPage = PaginatorHelper::resolvePerPage($request, 25, 'per_page', [10, 20, 25, 50, 100]);

        return view('admin.payments', [
            'perPage' => $perPage,
            'payments' => SaasPayment::query()
                ->with(['company', 'subscription.plan'])
                ->latest('id')
                ->paginate($perPage)
                ->withQueryString(),
        ]);
    }

    public function settings(PlatformSettingsService $settingsService): View
    {
        return view('admin.settings', [
            'configured' => $settingsService->configuredStatus(),
            'deploymentMode' => config('stitch_clean.deployment_mode', 'saas'),
            'selfHostedLicenseKey' => config('stitch_clean.self_hosted_license_key'),
            'razorpayKey' => config('stitch_clean.gateways.razorpay.key'),
            'stripeKey' => config('stitch_clean.gateways.stripe.key'),
            'whatsappApiUrl' => config('stitch_clean.whatsapp.api_url'),
        ]);
    }

    public function updateSettings(Request $request, PlatformSettingsService $settingsService): RedirectResponse
    {
        if (! Schema::hasTable('platform_settings')) {
            return redirect()->route('admin.settings.edit')
                ->withErrors(['settings' => 'Database table platform_settings not found. Run php artisan migrate first.']);
        }

        $validated = $request->validate([
            'deployment_mode' => ['required', Rule::in(['saas', 'self_hosted'])],
            'self_hosted_license_key' => ['nullable', 'string', 'max:255'],
            'razorpay_key' => ['nullable', 'string', 'max:255'],
            'razorpay_secret' => ['nullable', 'string', 'max:255'],
            'razorpay_webhook_secret' => ['nullable', 'string', 'max:255'],
            'stripe_key' => ['nullable', 'string', 'max:255'],
            'stripe_secret' => ['nullable', 'string', 'max:255'],
            'stripe_webhook_secret' => ['nullable', 'string', 'max:255'],
            'whatsapp_api_url' => ['nullable', 'url', 'max:500'],
            'whatsapp_api_token' => ['nullable', 'string', 'max:1000'],
        ]);

        $settingsService->updateFromInput($validated);

        return redirect()->route('admin.settings.edit')
            ->with('status', 'Payment gateway & platform settings saved.');
    }
}
