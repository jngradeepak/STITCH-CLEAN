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
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Platform-level Super Admin console for managing SaaS tenants, plans, and billing.
 */
class SuperAdminController extends Controller
{
    public function dashboard(PlatformSettingsService $settingsService): View
    {
        $totalShops = Company::query()->count();
        $activeShops = Company::query()->where('status', 'active')->count();
        $suspendedShops = Company::query()->where('status', 'suspended')->count();
        $totalOrders = Order::withoutGlobalScopes()->count();
        $activeSubscriptions = Subscription::query()->whereIn('status', ['active', 'trial'])->count();

        $revenueByCurrency = SaasPayment::query()
            ->where('status', 'captured')
            ->selectRaw('UPPER(currency) as currency_code, SUM(amount) as total_amount')
            ->groupByRaw('UPPER(currency)')
            ->pluck('total_amount', 'currency_code')
            ->map(fn ($amount) => (float) $amount)
            ->all();

        $saasCurrency = $settingsService->saasCurrency();
        $primaryRevenue = $revenueByCurrency[$saasCurrency] ?? 0.0;
        $otherRevenues = collect($revenueByCurrency)
            ->reject(fn ($amount, $code) => $code === $saasCurrency || $amount <= 0)
            ->all();

        return view('admin.dashboard', [
            'totalShops' => $totalShops,
            'activeShops' => $activeShops,
            'suspendedShops' => $suspendedShops,
            'totalOrders' => $totalOrders,
            'activeSubscriptions' => $activeSubscriptions,
            'saasCurrency' => $saasCurrency,
            'primaryRevenueFormatted' => $settingsService->formatSaasPrice($primaryRevenue, $saasCurrency),
            'otherRevenues' => $otherRevenues,
            'settingsService' => $settingsService,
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

    public function tenants(Request $request, PlatformSettingsService $settingsService): View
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
            'plans' => Plan::query()->where('is_active', true)->orderedByPrice()->get(),
            'saasCurrency' => $settingsService->saasCurrency(),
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
        SubscriptionService $subscriptionService,
        PlatformSettingsService $settingsService
    ): RedirectResponse {
        $supportedCurrencies = array_keys((array) config('stitch_clean.currencies', ['USD' => 'USD', 'INR' => 'INR']));

        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'currency' => ['nullable', 'string', Rule::in($supportedCurrencies)],
            'transaction_id' => ['nullable', 'string', 'max:120'],
        ]);

        $plan = Plan::query()->findOrFail($validated['plan_id']);
        $currency = strtoupper((string) ($validated['currency'] ?? $settingsService->saasCurrency()));
        $subscriptionService->activatePlan(
            $company,
            $plan,
            'manual',
            ($validated['transaction_id'] ?? null) ?: null,
            $currency
        );

        return back()->with('status', "Assigned {$plan->name} to {$company->name}.");
    }

    public function plans(PlatformSettingsService $settingsService): View
    {
        $saasCurrency = $settingsService->saasCurrency();

        return view('admin.plans', [
            'plans' => Plan::query()->withCount('subscriptions')->orderedByPrice($saasCurrency)->get(),
            'saasCurrency' => $saasCurrency,
            'saasCurrencySymbol' => $settingsService->currencySymbol($saasCurrency),
            'settingsService' => $settingsService,
        ]);
    }

    public function storePlan(Request $request, PlatformSettingsService $settingsService): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', 'unique:plans,slug'],
            'price' => ['required_without_all:price_inr,price_usd', 'nullable', 'numeric', 'min:0'],
            'price_inr' => ['required_without:price', 'nullable', 'numeric', 'min:0'],
            'price_usd' => ['required_without:price', 'nullable', 'numeric', 'min:0'],
            'billing_cycle' => ['required', Rule::in(['monthly', 'annual'])],
            'max_branches' => ['required', 'integer', 'min:1', 'max:500'],
            'max_monthly_orders' => ['nullable', 'integer', 'min:1'],
            'whatsapp_api_enabled' => ['nullable', 'boolean'],
        ]);

        $saasCurrency = $settingsService->saasCurrency();
        $primaryPrice = array_key_exists('price', $validated) && $validated['price'] !== null
            ? (float) $validated['price']
            : (float) ($saasCurrency === 'INR'
                ? ($validated['price_inr'] ?? 0)
                : ($validated['price_usd'] ?? $validated['price_inr'] ?? 0));

        $priceInr = array_key_exists('price_inr', $validated) && $validated['price_inr'] !== null
            ? (float) $validated['price_inr']
            : ($saasCurrency === 'INR' ? $primaryPrice : 0.0);

        $priceUsd = array_key_exists('price_usd', $validated) && $validated['price_usd'] !== null
            ? (float) $validated['price_usd']
            : ($saasCurrency === 'USD' ? $primaryPrice : 0.0);

        $slug = ! empty($validated['slug'])
            ? Str::slug($validated['slug'])
            : Str::slug($validated['name'].'-'.$validated['billing_cycle']);

        if (Plan::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        Plan::query()->create([
            'name' => $validated['name'],
            'slug' => $slug,
            'price' => $primaryPrice,
            'price_inr' => $priceInr,
            'price_usd' => $priceUsd,
            'billing_cycle' => $validated['billing_cycle'],
            'max_branches' => $validated['max_branches'],
            'max_monthly_orders' => $validated['max_monthly_orders'] ?? null,
            'whatsapp_api_enabled' => (bool) ($validated['whatsapp_api_enabled'] ?? false),
            'is_active' => true,
        ]);

        return redirect()->route('admin.plans.index')
            ->with('status', 'Subscription plan created.');
    }

    public function updatePlan(
        Request $request,
        Plan $plan,
        PlatformSettingsService $settingsService
    ): RedirectResponse {
        $validated = $request->validate([
            'price' => ['required', 'numeric', 'min:0'],
            'price_inr' => ['nullable', 'numeric', 'min:0'],
        ]);

        $saasCurrency = $settingsService->saasCurrency();
        $updates = [
            'price' => (float) $validated['price'],
        ];

        if ($saasCurrency === 'INR') {
            $updates['price_inr'] = (float) $validated['price'];
        } elseif ($saasCurrency === 'USD') {
            $updates['price_usd'] = (float) $validated['price'];
        }

        if (array_key_exists('price_inr', $validated) && $validated['price_inr'] !== null) {
            $updates['price_inr'] = (float) $validated['price_inr'];
        }

        $plan->update($updates);

        return redirect()->route('admin.plans.index')
            ->with('status', "{$plan->name} pricing updated.");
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
            'saasCurrency' => $settingsService->saasCurrency(),
            'currencies' => config('stitch_clean.currencies', []),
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

        $supportedCurrencies = array_keys((array) config('stitch_clean.currencies', ['USD' => 'USD']));

        $validated = $request->validate([
            'deployment_mode' => ['required', Rule::in(['saas', 'self_hosted'])],
            'saas_currency' => ['nullable', 'string', Rule::in($supportedCurrencies)],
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

    public function websiteSettings(PlatformSettingsService $settingsService): View
    {
        return view('admin.website-settings', [
            'website' => $settingsService->website(),
        ]);
    }

    public function updateWebsiteSettings(Request $request, PlatformSettingsService $settingsService): RedirectResponse
    {
        if (! Schema::hasTable('platform_settings')) {
            return redirect()->route('admin.website-settings.edit')
                ->withErrors(['settings' => 'Database table platform_settings not found. Run php artisan migrate first.']);
        }

        $validated = $request->validate([
            'site_name' => ['required', 'string', 'max:100'],
            'site_tagline' => ['nullable', 'string', 'max:200'],
            'site_logo_text' => ['nullable', 'string', 'max:10'],
            'site_logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'site_favicon' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg,ico', 'max:1024'],
            'remove_site_logo' => ['nullable', 'boolean'],
            'remove_site_favicon' => ['nullable', 'boolean'],
            'website_announcement_enabled' => ['nullable', 'boolean'],
            'website_announcement_text' => ['nullable', 'string', 'max:300'],
            'website_announcement_link_text' => ['nullable', 'string', 'max:80'],
            'website_announcement_link_url' => ['nullable', 'string', 'max:500'],
            'header_links' => ['nullable', 'array', 'max:12'],
            'header_links.*.label' => ['nullable', 'string', 'max:60'],
            'header_links.*.url' => ['nullable', 'string', 'max:500'],
            'website_header_login_text' => ['nullable', 'string', 'max:60'],
            'website_header_cta_text' => ['nullable', 'string', 'max:60'],
            'website_header_show_locale' => ['nullable', 'boolean'],
            'website_hero_badge' => ['nullable', 'string', 'max:200'],
            'website_hero_title' => ['required', 'string', 'max:255'],
            'website_hero_subtitle' => ['nullable', 'string', 'max:1000'],
            'website_hero_primary_cta_text' => ['nullable', 'string', 'max:80'],
            'website_hero_primary_cta_url' => ['nullable', 'string', 'max:500'],
            'website_hero_secondary_cta_text' => ['nullable', 'string', 'max:80'],
            'website_hero_secondary_cta_url' => ['nullable', 'string', 'max:500'],
            'website_auth_notice' => ['nullable', 'string', 'max:500'],
            'website_show_features' => ['nullable', 'boolean'],
            'website_features_title' => ['nullable', 'string', 'max:200'],
            'website_features_subtitle' => ['nullable', 'string', 'max:500'],
            'feature_items' => ['nullable', 'array', 'max:12'],
            'feature_items.*.badge' => ['nullable', 'string', 'max:60'],
            'feature_items.*.title' => ['nullable', 'string', 'max:120'],
            'feature_items.*.description' => ['nullable', 'string', 'max:500'],
            'website_show_workflows' => ['nullable', 'boolean'],
            'website_workflow_1_title' => ['nullable', 'string', 'max:150'],
            'website_workflow_1_description' => ['nullable', 'string', 'max:500'],
            'website_workflow_2_title' => ['nullable', 'string', 'max:150'],
            'website_workflow_2_description' => ['nullable', 'string', 'max:500'],
            'website_show_pricing' => ['nullable', 'boolean'],
            'website_pricing_title' => ['nullable', 'string', 'max:200'],
            'website_pricing_subtitle' => ['nullable', 'string', 'max:500'],
            'website_pricing_cta_text' => ['nullable', 'string', 'max:80'],
            'website_footer_description' => ['nullable', 'string', 'max:500'],
            'footer_links' => ['nullable', 'array', 'max:16'],
            'footer_links.*.label' => ['nullable', 'string', 'max:60'],
            'footer_links.*.url' => ['nullable', 'string', 'max:500'],
            'website_contact_email' => ['nullable', 'email', 'max:150'],
            'website_contact_phone' => ['nullable', 'string', 'max:60'],
            'website_contact_address' => ['nullable', 'string', 'max:300'],
            'website_footer_copyright' => ['nullable', 'string', 'max:255'],
            'website_footer_bottom_note' => ['nullable', 'string', 'max:200'],
            'website_meta_description' => ['nullable', 'string', 'max:500'],
        ]);

        $currentWebsite = $settingsService->website();
        $payload = [
            'site_name' => $validated['site_name'],
            'site_tagline' => $validated['site_tagline'] ?? '',
            'site_logo_text' => $validated['site_logo_text'] ?? 'S&C',
            'website_announcement_enabled' => $request->boolean('website_announcement_enabled') ? '1' : '0',
            'website_announcement_text' => $validated['website_announcement_text'] ?? '',
            'website_announcement_link_text' => $validated['website_announcement_link_text'] ?? '',
            'website_announcement_link_url' => $this->sanitizeUrl($validated['website_announcement_link_url'] ?? ''),
            'website_header_nav_links' => json_encode($this->normalizeLinkRows($request->input('header_links', [])), JSON_UNESCAPED_UNICODE),
            'website_header_login_text' => $validated['website_header_login_text'] ?? '',
            'website_header_cta_text' => $validated['website_header_cta_text'] ?? '',
            'website_header_show_locale' => $request->boolean('website_header_show_locale') ? '1' : '0',
            'website_hero_badge' => $validated['website_hero_badge'] ?? '',
            'website_hero_title' => $validated['website_hero_title'],
            'website_hero_subtitle' => $validated['website_hero_subtitle'] ?? '',
            'website_hero_primary_cta_text' => $validated['website_hero_primary_cta_text'] ?? '',
            'website_hero_primary_cta_url' => $this->sanitizeUrl($validated['website_hero_primary_cta_url'] ?? ''),
            'website_hero_secondary_cta_text' => $validated['website_hero_secondary_cta_text'] ?? '',
            'website_hero_secondary_cta_url' => $this->sanitizeUrl($validated['website_hero_secondary_cta_url'] ?? ''),
            'website_auth_notice' => $validated['website_auth_notice'] ?? '',
            'website_show_features' => $request->boolean('website_show_features') ? '1' : '0',
            'website_features_title' => $validated['website_features_title'] ?? '',
            'website_features_subtitle' => $validated['website_features_subtitle'] ?? '',
            'website_features_items' => json_encode($this->normalizeFeatureRows($request->input('feature_items', [])), JSON_UNESCAPED_UNICODE),
            'website_show_workflows' => $request->boolean('website_show_workflows') ? '1' : '0',
            'website_workflow_1_title' => $validated['website_workflow_1_title'] ?? '',
            'website_workflow_1_description' => $validated['website_workflow_1_description'] ?? '',
            'website_workflow_2_title' => $validated['website_workflow_2_title'] ?? '',
            'website_workflow_2_description' => $validated['website_workflow_2_description'] ?? '',
            'website_show_pricing' => $request->boolean('website_show_pricing') ? '1' : '0',
            'website_pricing_title' => $validated['website_pricing_title'] ?? '',
            'website_pricing_subtitle' => $validated['website_pricing_subtitle'] ?? '',
            'website_pricing_cta_text' => $validated['website_pricing_cta_text'] ?? '',
            'website_footer_description' => $validated['website_footer_description'] ?? '',
            'website_footer_links' => json_encode($this->normalizeLinkRows($request->input('footer_links', [])), JSON_UNESCAPED_UNICODE),
            'website_contact_email' => $validated['website_contact_email'] ?? '',
            'website_contact_phone' => $validated['website_contact_phone'] ?? '',
            'website_contact_address' => $validated['website_contact_address'] ?? '',
            'website_footer_copyright' => $validated['website_footer_copyright'] ?? '',
            'website_footer_bottom_note' => $validated['website_footer_bottom_note'] ?? '',
            'website_meta_description' => $validated['website_meta_description'] ?? '',
        ];

        if ($request->boolean('remove_site_logo') && ! $request->hasFile('site_logo')) {
            $settingsService->deleteBrandingAsset($currentWebsite['site_logo_path']);
            $payload['site_logo_path'] = '';
        }

        if ($request->hasFile('site_logo')) {
            $newLogoPath = $settingsService->storeBrandingAsset($request->file('site_logo'), 'logo');
            $settingsService->deleteBrandingAsset($currentWebsite['site_logo_path']);
            $payload['site_logo_path'] = $newLogoPath;
        }

        if ($request->boolean('remove_site_favicon') && ! $request->hasFile('site_favicon')) {
            $settingsService->deleteBrandingAsset($currentWebsite['site_favicon_path']);
            $payload['site_favicon_path'] = '';
        }

        if ($request->hasFile('site_favicon')) {
            $newFaviconPath = $settingsService->storeBrandingAsset($request->file('site_favicon'), 'favicon');
            $settingsService->deleteBrandingAsset($currentWebsite['site_favicon_path']);
            $payload['site_favicon_path'] = $newFaviconPath;
        }

        $settingsService->updateFromInput($payload);

        return redirect()->route('admin.website-settings.edit')
            ->with('status', 'Website settings updated successfully.');
    }

    public function smtpSettings(PlatformSettingsService $settingsService): View
    {
        return view('admin.smtp-settings', [
            'configured' => $settingsService->configuredStatus(),
            'mailMailer' => (string) config('mail.default', 'log'),
            'mailHost' => (string) (config('mail.mailers.smtp.host') ?? ''),
            'mailPort' => (string) (config('mail.mailers.smtp.port') ?? '587'),
            'mailEncryption' => $this->resolveCurrentEncryption(),
            'mailUsername' => (string) (config('mail.mailers.smtp.username') ?? ''),
            'mailFromAddress' => (string) (config('mail.from.address') ?? ''),
            'mailFromName' => (string) (config('mail.from.name') ?? config('app.name', 'Stitch & Clean')),
            'mailEhloDomain' => (string) (config('mail.mailers.smtp.local_domain') ?? ''),
        ]);
    }

    public function updateSmtpSettings(Request $request, PlatformSettingsService $settingsService): RedirectResponse
    {
        if (! Schema::hasTable('platform_settings')) {
            return redirect()->route('admin.smtp-settings.edit')
                ->withErrors(['settings' => 'Database table platform_settings not found. Run php artisan migrate first.']);
        }

        $validated = $request->validate([
            'mail_mailer' => ['required', Rule::in(['smtp', 'log', 'sendmail'])],
            'mail_host' => ['nullable', 'required_if:mail_mailer,smtp', 'string', 'max:255'],
            'mail_port' => ['nullable', 'required_if:mail_mailer,smtp', 'integer', 'min:1', 'max:65535'],
            'mail_encryption' => ['nullable', Rule::in(['', 'tls', 'smtps', 'none'])],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:500'],
            'mail_from_address' => ['required', 'email', 'max:255'],
            'mail_from_name' => ['required', 'string', 'max:150'],
            'mail_ehlo_domain' => ['nullable', 'string', 'max:255'],
        ]);

        $settingsService->updateFromInput([
            'mail_mailer' => $validated['mail_mailer'],
            'mail_host' => $validated['mail_host'] ?? '',
            'mail_port' => isset($validated['mail_port']) ? (string) $validated['mail_port'] : '',
            'mail_encryption' => $validated['mail_encryption'] ?? '',
            'mail_username' => $validated['mail_username'] ?? '',
            'mail_password' => $validated['mail_password'] ?? '',
            'mail_from_address' => $validated['mail_from_address'],
            'mail_from_name' => $validated['mail_from_name'],
            'mail_ehlo_domain' => $validated['mail_ehlo_domain'] ?? '',
        ]);

        return redirect()->route('admin.smtp-settings.edit')
            ->with('status', 'SMTP & mail settings saved.');
    }

    public function sendTestEmail(Request $request, PlatformSettingsService $settingsService): RedirectResponse
    {
        $validated = $request->validate([
            'test_email' => ['required', 'email', 'max:255'],
        ]);

        $settingsService->applyToConfig();
        $settingsService->purgeMailer();

        $website = $settingsService->website();
        $siteName = $website['site_name'];
        $mailer = (string) config('mail.default', 'log');

        try {
            Mail::raw(
                "This is a test email from {$siteName}.\n\nMailer: {$mailer}\nHost: ".(config('mail.mailers.smtp.host') ?: 'N/A')."\nSent at: ".now()->toDateTimeString(),
                function ($message) use ($validated, $siteName): void {
                    $message->to($validated['test_email'])
                        ->subject("{$siteName} — SMTP Test Email");
                }
            );
        } catch (\Throwable $e) {
            return redirect()->route('admin.smtp-settings.edit')
                ->withInput()
                ->withErrors(['smtp_test' => 'Failed to send test email: '.$e->getMessage()]);
        }

        return redirect()->route('admin.smtp-settings.edit')
            ->with('status', "Test email sent to {$validated['test_email']} using ".strtoupper($mailer).' mailer.');
    }

    private function resolveCurrentEncryption(): string
    {
        $configured = config('stitch_clean.mail_encryption');
        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        $scheme = config('mail.mailers.smtp.scheme');
        if ($scheme === 'smtps') {
            return 'smtps';
        }

        if ($scheme === 'smtp') {
            return config('mail.mailers.smtp.auto_tls', true) === false ? 'none' : 'tls';
        }

        return '';
    }

    /**
     * @param  mixed  $rows
     * @return array<int, array{label: string, url: string}>
     */
    private function normalizeLinkRows(mixed $rows): array
    {
        if (! is_array($rows)) {
            return [];
        }

        $normalized = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $label = trim((string) ($row['label'] ?? ''));
            $url = $this->sanitizeUrl((string) ($row['url'] ?? ''));
            if ($label !== '' && $url !== '') {
                $normalized[] = [
                    'label' => $label,
                    'url' => $url,
                ];
            }
        }

        return $normalized;
    }

    /**
     * @param  mixed  $rows
     * @return array<int, array{badge: string, title: string, description: string}>
     */
    private function normalizeFeatureRows(mixed $rows): array
    {
        if (! is_array($rows)) {
            return [];
        }

        $normalized = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $badge = trim((string) ($row['badge'] ?? ''));
            $title = trim((string) ($row['title'] ?? ''));
            $description = trim((string) ($row['description'] ?? ''));
            if ($title !== '') {
                $normalized[] = [
                    'badge' => $badge,
                    'title' => $title,
                    'description' => $description,
                ];
            }
        }

        return $normalized;
    }

    private function sanitizeUrl(string $url): string
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return '';
        }

        if (preg_match('/^\s*(javascript|data|vbscript):/i', $trimmed)) {
            return '';
        }

        return $trimmed;
    }
}
