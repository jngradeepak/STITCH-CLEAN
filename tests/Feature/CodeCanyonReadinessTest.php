<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\AuthTenant\Enums\UserRole;
use App\Modules\AuthTenant\Models\Branch;
use App\Modules\AuthTenant\Models\PlatformSetting;
use App\Modules\AuthTenant\Services\PlatformSettingsService;
use App\Modules\AuthTenant\Services\ShopOnboardingService;
use App\Modules\Customers\Models\Customer;
use App\Modules\OrdersPOS\Services\OrderBookingService;
use App\Modules\Subscriptions\Models\Plan;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\StitchCleanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CodeCanyonReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_manage_tenants_plans_and_suspend_shops(): void
    {
        $this->seed(StitchCleanSeeder::class);

        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Shop Owner',
            'shop_name' => 'Alpha Tailors',
            'email' => 'alpha.owner@tailors.in',
            'phone' => '9812345000',
            'password' => 'Password123',
        ]);

        // Normal shop owner must be blocked from Super Admin console.
        $this->actingAs($shop['user']);
        $this->get('/admin/dashboard')->assertForbidden();

        $superAdmin = User::query()->create([
            'name' => 'Platform Admin',
            'email' => 'super@stitchclean.com',
            'phone' => '9000000099',
            'password' => 'Password123',
            'role_type' => UserRole::SUPER_ADMIN->value,
            'status' => 'active',
        ]);

        $this->post('/logout')->assertRedirect('/login');

        // Super Admin logs in and reaches platform dashboard cleanly.
        $this->post('/login', [
            'login' => 'super@stitchclean.com',
            'password' => 'Password123',
        ])->assertRedirect('/admin/dashboard');

        $this->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Platform Overview')
            ->assertSee('Alpha Tailors');

        $this->get('/admin/tenants')
            ->assertOk()
            ->assertSee('Alpha Tailors');

        $this->get('/admin/plans')
            ->assertOk()
            ->assertSee('Starter Plan');

        // Create a new plan and assign it to Alpha Tailors.
        $this->post('/admin/plans', [
            'name' => 'Enterprise Annual',
            'price_inr' => 19999,
            'price_usd' => 299,
            'billing_cycle' => 'annual',
            'max_branches' => 10,
            'whatsapp_api_enabled' => '1',
        ])->assertRedirect('/admin/plans');

        $enterprisePlan = Plan::query()->where('name', 'Enterprise Annual')->firstOrFail();

        $this->post("/admin/tenants/{$shop['company']->id}/assign-plan", [
            'plan_id' => $enterprisePlan->id,
            'currency' => 'INR',
            'transaction_id' => 'MANUAL-ENT-01',
        ])->assertRedirect();

        $this->get('/admin/payments')
            ->assertOk()
            ->assertSee('MANUAL-ENT-01');

        // Configure Razorpay, Stripe & WhatsApp API settings from Super Admin UI.
        $this->get('/admin/settings')
            ->assertOk()
            ->assertSee('Payment Gateways');

        $this->put('/admin/settings', [
            'deployment_mode' => 'saas',
            'razorpay_key' => 'rzp_live_admin_key',
            'razorpay_secret' => 'rzp_live_secret_123',
            'razorpay_webhook_secret' => 'rzp_wh_123',
            'stripe_key' => 'pk_live_admin_key',
            'stripe_secret' => 'sk_live_secret_123',
            'stripe_webhook_secret' => 'whsec_123',
            'whatsapp_api_url' => 'https://graph.facebook.com/v20.0/999/messages',
            'whatsapp_api_token' => 'wa_token_123',
        ])->assertRedirect('/admin/settings');

        $this->assertDatabaseHas('platform_settings', [
            'key' => 'razorpay_key',
            'value' => 'rzp_live_admin_key',
        ]);
        $this->assertSame('rzp_live_secret_123', config('stitch_clean.gateways.razorpay.secret'));

        // Updating non-secret key with blank secret preserves existing secret.
        $this->put('/admin/settings', [
            'deployment_mode' => 'saas',
            'razorpay_key' => 'rzp_live_updated_key',
            'razorpay_secret' => '',
            'stripe_key' => 'pk_live_admin_key',
            'stripe_secret' => '',
        ])->assertRedirect('/admin/settings');

        $storedSecret = PlatformSetting::query()->where('key', 'razorpay_secret')->value('value');
        $this->assertNotNull($storedSecret);
        $this->assertNotSame('rzp_live_secret_123', $storedSecret);
        $this->assertSame('rzp_live_secret_123', Crypt::decryptString($storedSecret));

        config(['stitch_clean.gateways.razorpay.secret' => null]);
        app(PlatformSettingsService::class)->applyToConfig();
        $this->assertSame('rzp_live_secret_123', config('stitch_clean.gateways.razorpay.secret'));

        // Suspending the shop blocks owner dashboard access and login.
        $this->patch("/admin/tenants/{$shop['company']->id}/status")->assertRedirect();
        $this->assertSame('suspended', $shop['company']->fresh()->status);

        $this->post('/logout')->assertRedirect('/login');

        $this->actingAs($shop['user']);
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_stripe_checkout_session_and_verification_activates_plan(): void
    {
        $this->seed(StitchCleanSeeder::class);

        config(['stitch_clean.gateways.stripe.secret' => 'sk_test_12345']);

        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Stripe Owner',
            'shop_name' => 'Global Laundry',
            'email' => 'stripe@laundry.com',
            'phone' => '9876500111',
            'password' => 'Password123',
            'currency' => 'USD',
        ]);

        $growthPlan = Plan::query()->where('slug', 'growth-monthly')->firstOrFail();

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_test_999',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_999',
            ], 200),
            'https://api.stripe.com/v1/checkout/sessions/cs_test_999' => Http::response([
                'id' => 'cs_test_999',
                'payment_status' => 'paid',
                'payment_intent' => 'pi_test_999',
                'metadata' => [
                    'company_id' => (string) $shop['company']->id,
                    'plan_slug' => 'growth-monthly',
                ],
            ], 200),
        ]);

        $this->actingAs($shop['user']);

        $this->post('/billing/checkout/stripe', [
            'plan_id' => $growthPlan->id,
        ])->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_999');

        $this->get('/billing/success/stripe?session_id=cs_test_999')
            ->assertRedirect('/billing');

        $this->assertDatabaseHas('saas_payments', [
            'company_id' => $shop['company']->id,
            'gateway' => 'stripe',
            'transaction_id' => 'pi_test_999',
            'currency' => 'USD',
            'status' => 'captured',
        ]);
    }

    public function test_logo_upload_customer_ajax_search_and_branch_filters_work(): void
    {
        Storage::fake('public');
        $this->seed(StitchCleanSeeder::class);

        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Logo Owner',
            'shop_name' => 'Modern Boutique',
            'email' => 'modern@boutique.in',
            'phone' => '9811199999',
            'password' => 'Password123',
        ]);

        $proPlan = Plan::query()->where('slug', 'multi-branch-pro-monthly')->firstOrFail();
        app(\App\Modules\Subscriptions\Services\SubscriptionService::class)
            ->activatePlan($shop['company'], $proPlan, 'manual', 'PRO-1', 'INR');

        $this->actingAs($shop['user']);

        $logo = UploadedFile::fake()->image('shop-logo.png', 300, 300);

        $this->put('/settings/shop', [
            'name' => 'Modern Boutique',
            'phone' => '9811199999',
            'tax_mode' => 'non_gst',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
            'invoice_prefix' => 'MOD',
            'logo' => $logo,
        ])->assertRedirect('/settings/shop');

        $shop['company']->refresh();
        $this->assertNotNull($shop['company']->logo_path);
        Storage::disk('public')->assertExists($shop['company']->logo_path);

        $branchTwo = Branch::query()->create([
            'company_id' => $shop['company']->id,
            'name' => 'City Center Branch',
            'status' => 'active',
        ]);

        $customer = Customer::query()->create([
            'company_id' => $shop['company']->id,
            'name' => 'Karan Malhotra',
            'phone' => '9899988877',
        ]);

        $this->getJson('/customers/search?q=Karan')
            ->assertOk()
            ->assertJsonPath('customers.0.id', $customer->id)
            ->assertJsonPath('customers.0.name', 'Karan Malhotra');

        $booking = app(OrderBookingService::class);
        $orderMain = $booking->book([
            'customer_id' => $customer->id,
            'branch_id' => $shop['branch']->id,
            'items' => [['garment_name' => 'Main Branch Shirt', 'quantity' => 1, 'unit_price' => 400]],
        ], $shop['user']->id);

        $orderTwo = $booking->book([
            'customer_id' => $customer->id,
            'branch_id' => $branchTwo->id,
            'items' => [['garment_name' => 'City Branch Coat', 'quantity' => 1, 'unit_price' => 800]],
        ], $shop['user']->id);

        $this->get('/orders?branch_id='.$branchTwo->id)
            ->assertOk()
            ->assertSee($orderTwo->order_number)
            ->assertDontSee($orderMain->order_number);

        $this->get('/reports?branch_id='.$branchTwo->id)
            ->assertOk()
            ->assertSee('800.00');
    }

    public function test_demo_data_seeder_and_installer_screens_work(): void
    {
        $lockFile = storage_path('framework/testing/test_installed.lock');
        @unlink($lockFile);
        config(['stitch_clean.install_lock_path' => $lockFile]);

        $this->get('/install')
            ->assertOk()
            ->assertSee('Stitch &amp; Clean Web Installer', false);

        $this->get('/install/database')
            ->assertOk()
            ->assertSee('Configure Application &amp; Database', false);

        $this->get('/install/setup')
            ->assertOk()
            ->assertSee('Create Super Admin Account', false);

        $this->seed(DemoDataSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'admin@stitchclean.com', 'role_type' => UserRole::SUPER_ADMIN->value]);
        $this->assertDatabaseHas('users', ['email' => 'owner@stitchclean.com', 'role_type' => UserRole::SHOP_OWNER->value]);
        $this->assertDatabaseHas('companies', ['name' => 'Royal Stitch & Dry Clean']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Every Garment. Every Measurement. Every Order.')
            ->assertSee('Growth Plan');

        $this->get('/login')
            ->assertOk()
            ->assertSee('Demo Quick-Fill Accounts');

        // Demo Quick-Fill Accounts must stay hidden when running in production.
        $previousEnv = app()->environment();
        app()->detectEnvironment(fn () => 'production');
        try {
            $this->get('/login')
                ->assertOk()
                ->assertDontSee('Demo Quick-Fill Accounts');
        } finally {
            app()->detectEnvironment(fn () => $previousEnv);
        }

        // When lock file exists, installer redirects cleanly and blocks POST.
        file_put_contents($lockFile, 'installed');
        $this->get('/install')->assertRedirect('/');
        $this->post('/install/finish')->assertNotFound();
        @unlink($lockFile);
    }

    public function test_saas_pricing_and_stripe_checkout_adapt_to_configured_platform_currency(): void
    {
        $this->seed(StitchCleanSeeder::class);

        $superAdmin = User::query()->create([
            'name' => 'Global Admin',
            'email' => 'global.admin@stitchclean.com',
            'phone' => '9000000077',
            'password' => 'Password123',
            'role_type' => UserRole::SUPER_ADMIN->value,
            'status' => 'active',
        ]);

        // Default SaaS currency is USD on landing page (not hardcoded INR).
        $this->get('/')
            ->assertOk()
            ->assertSee('$19')
            ->assertDontSee('&#8377;999', false);

        // Super Admin switches platform SaaS currency to GBP and configures Stripe only.
        $this->actingAs($superAdmin)
            ->put('/admin/settings', [
                'deployment_mode' => 'saas',
                'saas_currency' => 'GBP',
                'stripe_key' => 'pk_test_uk',
                'stripe_secret' => 'sk_test_uk',
            ])
            ->assertRedirect('/admin/settings');

        $growthPlan = Plan::query()->where('slug', 'growth-monthly')->firstOrFail();

        $this->patch("/admin/plans/{$growthPlan->id}", [
            'price' => 25,
        ])->assertRedirect('/admin/plans');

        $this->post('/admin/plans', [
            'name' => 'UK Studio Annual',
            'price' => 240,
            'billing_cycle' => 'annual',
            'max_branches' => 2,
        ])->assertRedirect('/admin/plans');

        // Landing page renders GBP pricing cleanly.
        $this->get('/')
            ->assertOk()
            ->assertSee('£25')
            ->assertSee('£240');

        // Tenant billing page shows GBP Stripe checkout and hides unconfigured Razorpay button.
        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'London Tailor',
            'shop_name' => 'Mayfair Bespoke',
            'email' => 'owner@mayfair.co.uk',
            'phone' => '02079460111',
            'country_code' => 'GB',
            'password' => 'Password123',
        ]);

        $this->actingAs($shop['user']);
        $this->get('/billing')
            ->assertOk()
            ->assertSee('Pay £25 with Stripe')
            ->assertDontSee('with Razorpay');

        Http::fake([
            'https://api.stripe.com/v1/checkout/sessions' => Http::response([
                'id' => 'cs_uk_123',
                'url' => 'https://checkout.stripe.com/c/pay/cs_uk_123',
            ], 200),
            'https://api.stripe.com/v1/checkout/sessions/cs_uk_123' => Http::response([
                'id' => 'cs_uk_123',
                'currency' => 'gbp',
                'payment_status' => 'paid',
                'payment_intent' => 'pi_uk_123',
                'metadata' => [
                    'company_id' => (string) $shop['company']->id,
                    'plan_slug' => 'growth-monthly',
                    'saas_currency' => 'GBP',
                ],
            ], 200),
        ]);

        $this->post('/billing/checkout/stripe', [
            'plan_id' => $growthPlan->id,
        ])->assertRedirect('https://checkout.stripe.com/c/pay/cs_uk_123');

        Http::assertSent(fn ($request) => str_contains($request->url(), 'api.stripe.com/v1/checkout/sessions')
            && ($request['line_items[0][price_data][currency]'] ?? null) === 'gbp'
            && (int) ($request['line_items[0][price_data][unit_amount]'] ?? 0) === 2500);

        $this->get('/billing/success/stripe?session_id=cs_uk_123')
            ->assertRedirect('/billing');

        $this->assertDatabaseHas('saas_payments', [
            'company_id' => $shop['company']->id,
            'gateway' => 'stripe',
            'transaction_id' => 'pi_uk_123',
            'currency' => 'GBP',
            'amount' => 25.00,
            'status' => 'captured',
        ]);

        // Super Admin dashboard displays GBP revenue in the configured SaaS currency.
        $this->actingAs($superAdmin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('SaaS Revenue (GBP)')
            ->assertSee('£25');
    }
}
