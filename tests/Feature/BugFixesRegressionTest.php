<?php

namespace Tests\Feature;

use App\Http\Controllers\InstallController;
use App\Models\User;
use App\Modules\AuthTenant\Enums\UserRole;
use App\Modules\AuthTenant\Services\CredentialAuthService;
use App\Modules\AuthTenant\Services\ShopOnboardingService;
use App\Modules\AuthTenant\Services\StaffManagementService;
use App\Modules\Catalog\Models\Service;
use App\Modules\OrdersPOS\Enums\OrderStatus;
use App\Modules\OrdersPOS\Services\OrderBookingService;
use App\Modules\OrdersPOS\Services\OrderStatusAndPaymentService;
use App\Modules\Subscriptions\Models\Plan;
use App\Modules\WorkshopKarigar\Models\KarigarAssignment;
use App\Modules\WorkshopKarigar\Services\WorkshopService;
use Carbon\Carbon;
use Database\Seeders\StitchCleanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use ReflectionMethod;
use Tests\TestCase;

class BugFixesRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StitchCleanSeeder::class);
    }

    public function test_workshop_unassigned_filter_does_not_leak_other_karigar_rework_items(): void
    {
        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Owner',
            'shop_name' => 'Filter Guard Shop',
            'email' => 'owner@filterguard.in',
            'phone' => '9876500010',
            'password' => 'Password123',
        ]);

        $karigarOne = app(StaffManagementService::class)->addStaffMember($shop['company']->id, [
            'name' => 'Karigar One',
            'email' => 'k1@filterguard.in',
            'phone' => '9876500011',
            'password' => 'Password123',
            'role_name' => UserRole::MASTER_KARIGAR->value,
            'wage_type' => 'piece_rate',
        ]);

        $karigarTwo = app(StaffManagementService::class)->addStaffMember($shop['company']->id, [
            'name' => 'Karigar Two',
            'email' => 'k2@filterguard.in',
            'phone' => '9876500012',
            'password' => 'Password123',
            'role_name' => UserRole::MASTER_KARIGAR->value,
            'wage_type' => 'piece_rate',
        ]);

        $this->actingAs($shop['user']);
        $shirtService = Service::query()->where('name', 'Shirt Stitching')->firstOrFail();

        $orderOne = app(OrderBookingService::class)->book([
            'customer_name' => 'Alice Client',
            'customer_phone' => '9800000101',
            'items' => [['service_id' => $shirtService->id, 'garment_name' => 'Alice Shirt', 'quantity' => 1]],
        ], $shop['user']->id);

        $orderTwo = app(OrderBookingService::class)->book([
            'customer_name' => 'Bob Client',
            'customer_phone' => '9800000102',
            'items' => [['service_id' => $shirtService->id, 'garment_name' => 'Bob Rework Shirt', 'quantity' => 1]],
        ], $shop['user']->id);

        $itemOne = $orderOne->items->firstOrFail();
        $itemTwo = $orderTwo->items->firstOrFail();

        app(WorkshopService::class)->assignItem($itemOne, $karigarOne->user_id, 'stitching', null, $shop['user']->id);
        app(WorkshopService::class)->assignItem($itemTwo, $karigarTwo->user_id, 'stitching', null, $shop['user']->id);
        app(WorkshopService::class)->scanAndAdvanceItem($itemTwo->item_tag_code, OrderStatus::REWORK, $shop['user']->id);

        // Karigar One filtering unassigned must NOT see Karigar Two's rework garment.
        $this->actingAs($karigarOne->user);
        $this->get('/workshop?job_status=unassigned')
            ->assertOk()
            ->assertDontSee('Bob Rework Shirt')
            ->assertDontSee('Bob Client');

        // Karigar One cannot scan-advance Karigar Two's garment tag.
        $this->post('/workshop/scan-stage', [
            'code' => $itemTwo->item_tag_code,
            'status' => OrderStatus::READY_FOR_DELIVERY->value,
        ])->assertSessionHasErrors('code');
    }

    public function test_february_salary_deduction_uses_28_days_even_on_31st_of_month(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 3, 31, 10, 0, 0));

        try {
            $breakdown = app(WorkshopService::class)->calculateMonthlySalaryBreakdown(28000.0, '2026-02', 2.0);

            $this->assertSame(28, $breakdown['working_days']);
            $this->assertSame(2000.0, $breakdown['deduction_amount']);
            $this->assertSame(26000.0, $breakdown['net_amount']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_deactivated_karigar_with_earnings_remains_in_ledger_history(): void
    {
        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Owner',
            'shop_name' => 'Ledger History Shop',
            'email' => 'owner@ledgerhistory.in',
            'phone' => '9876500020',
            'password' => 'Password123',
        ]);

        $karigar = app(StaffManagementService::class)->addStaffMember($shop['company']->id, [
            'name' => 'Former Tailor',
            'email' => 'former@ledgerhistory.in',
            'phone' => '9876500021',
            'password' => 'Password123',
            'role_name' => UserRole::MASTER_KARIGAR->value,
            'wage_type' => 'piece_rate',
        ]);

        $this->actingAs($shop['user']);
        $shirtService = Service::query()->where('name', 'Shirt Stitching')->firstOrFail();

        $order = app(OrderBookingService::class)->book([
            'customer_name' => 'Client One',
            'customer_phone' => '9800000201',
            'items' => [['service_id' => $shirtService->id, 'quantity' => 1]],
        ], $shop['user']->id);

        $assignment = app(WorkshopService::class)->assignItem($order->items->firstOrFail(), $karigar->user_id, 'stitching', 200, $shop['user']->id);
        app(WorkshopService::class)->completeAssignment($assignment, $shop['user']->id);

        $this->patch("/staff/{$karigar->id}/status")->assertRedirect();

        $this->get('/workshop/wages')
            ->assertOk()
            ->assertSee('Former Tailor')
            ->assertSee('200.00');
    }

    public function test_self_hosted_mode_allows_multiple_branches_and_whatsapp_api(): void
    {
        Http::fake(['https://graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.self']]], 200)]);
        config([
            'stitch_clean.deployment_mode' => 'self_hosted',
            'stitch_clean.whatsapp.api_url' => 'https://graph.facebook.com/v20.0/12345/messages',
            'stitch_clean.whatsapp.api_token' => 'test-token',
        ]);

        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Self Owner',
            'shop_name' => 'Self Hosted Boutique',
            'email' => 'self@boutique.in',
            'phone' => '9876500030',
            'password' => 'Password123',
        ]);

        // Starter trial plan has max_branches = 1 and whatsapp_api_enabled = false,
        // but self_hosted mode must bypass both limits.
        $this->actingAs($shop['user']);
        $this->post('/branches', [
            'name' => 'Second Branch',
            'phone' => '9876500031',
        ])->assertRedirect('/branches');

        $this->assertDatabaseHas('branches', [
            'company_id' => $shop['company']->id,
            'name' => 'Second Branch',
        ]);

        $order = app(OrderBookingService::class)->book([
            'customer_name' => 'WhatsApp Self Client',
            'customer_phone' => '9812345099',
            'items' => [['garment_name' => 'Blazer', 'quantity' => 1, 'unit_price' => 500]],
        ], $shop['user']->id);

        app(OrderStatusAndPaymentService::class)->updateStatus(
            $order,
            OrderStatus::READY_FOR_DELIVERY,
            'R-1',
            null,
            $shop['user']->id
        );

        Http::assertSent(fn ($request) => str_contains($request->url(), 'graph.facebook.com')
            && $request['to'] === '919812345099');
    }

    public function test_razorpay_rejects_usd_plan_without_explicit_inr_price(): void
    {
        config([
            'stitch_clean.saas_currency' => 'USD',
            'stitch_clean.gateways.razorpay.key' => 'rzp_test',
            'stitch_clean.gateways.razorpay.secret' => 'rzp_secret',
        ]);

        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'USD Owner',
            'shop_name' => 'USD Laundry',
            'email' => 'usd@laundry.com',
            'phone' => '9876500040',
            'password' => 'Password123',
            'currency' => 'USD',
        ]);

        $usdOnlyPlan = Plan::query()->create([
            'name' => 'US Studio Monthly',
            'slug' => 'us-studio-monthly',
            'price' => 49.00,
            'price_inr' => 0.00,
            'price_usd' => 49.00,
            'billing_cycle' => 'monthly',
            'max_branches' => 2,
            'is_active' => true,
        ]);

        $this->actingAs($shop['user']);

        $this->get('/billing')
            ->assertOk()
            ->assertDontSee('Pay &#8377;49 with Razorpay', false);

        $this->postJson('/billing/checkout/razorpay', [
            'plan_id' => $usdOnlyPlan->id,
        ])->assertUnprocessable();
    }

    public function test_cancelled_orders_block_payment_delivery_and_workshop_assignment(): void
    {
        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Cancel Owner',
            'shop_name' => 'Cancel Guard Shop',
            'email' => 'cancel@guard.in',
            'phone' => '9876500050',
            'password' => 'Password123',
        ]);

        $karigar = app(StaffManagementService::class)->addStaffMember($shop['company']->id, [
            'name' => 'Cancel Karigar',
            'email' => 'ckarigar@guard.in',
            'phone' => '9876500051',
            'password' => 'Password123',
            'role_name' => UserRole::MASTER_KARIGAR->value,
            'wage_type' => 'piece_rate',
        ]);

        $this->actingAs($shop['user']);
        $order = app(OrderBookingService::class)->book([
            'customer_name' => 'Cancelled Client',
            'customer_phone' => '9800000501',
            'items' => [['garment_name' => 'Suit', 'quantity' => 1, 'unit_price' => 1000]],
        ], $shop['user']->id);

        app(OrderStatusAndPaymentService::class)->updateStatus(
            $order,
            OrderStatus::CANCELLED,
            null,
            'Customer cancelled',
            $shop['user']->id
        );

        $this->get("/orders/{$order->id}")
            ->assertOk()
            ->assertDontSee('Collect Balance');

        $this->post("/orders/{$order->id}/payments", [
            'amount' => 500,
            'payment_mode' => 'cash',
        ])->assertSessionHasErrors('order');

        $this->post("/deliveries/{$order->id}/complete", [
            'collect_amount' => 0,
        ])->assertSessionHasErrors('order');

        $this->post("/workshop/items/{$order->items->firstOrFail()->id}/assign", [
            'karigar_id' => $karigar->user_id,
            'stage' => 'stitching',
        ])->assertSessionHasErrors('order_item');
    }

    public function test_super_admin_dashboard_redirect_dashboard_visibility_and_reports_validation(): void
    {
        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Vis Owner',
            'shop_name' => 'Visibility Shop',
            'email' => 'vis@shop.in',
            'phone' => '9876500060',
            'password' => 'Password123',
        ]);

        $karigar = app(StaffManagementService::class)->addStaffMember($shop['company']->id, [
            'name' => 'Vis Karigar',
            'email' => 'visk@shop.in',
            'phone' => '9876500061',
            'password' => 'Password123',
            'role_name' => UserRole::MASTER_KARIGAR->value,
        ]);

        $superAdmin = User::query()->create([
            'name' => 'Super',
            'email' => 'super.vis@stitchclean.com',
            'phone' => '9000000062',
            'password' => 'Password123',
            'role_type' => UserRole::SUPER_ADMIN->value,
            'status' => 'active',
        ]);

        // Super Admin visiting /dashboard redirects cleanly to /admin/dashboard without logout.
        $this->actingAs($superAdmin);
        $this->get('/dashboard')->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($superAdmin);

        // Karigar must NOT see Today's Collection or Pending Balance or Full Schedule link on /dashboard.
        $this->actingAs($karigar->user);
        $this->get('/dashboard')
            ->assertOk()
            ->assertDontSee("Today's Collection", false)
            ->assertDontSee('Pending Balance')
            ->assertDontSee('Full Schedule');

        // Reports handles invalid dates gracefully with validation errors (not 500).
        $this->actingAs($shop['user']);
        $this->get('/reports?from=not-a-date')->assertSessionHasErrors('from');
    }

    public function test_installer_locks_when_users_exist_and_env_writer_preserves_dollar_passwords(): void
    {
        $lockFile = storage_path('framework/testing/test_lock_check.lock');
        @unlink($lockFile);
        config(['stitch_clean.install_lock_path' => $lockFile]);

        User::query()->create([
            'name' => 'CLI Admin',
            'email' => 'cli@admin.com',
            'phone' => '9000000069',
            'password' => 'Password123',
            'role_type' => UserRole::SUPER_ADMIN->value,
            'status' => 'active',
        ]);

        // Even without lock file, existing users lock the web installer.
        $this->get('/install')->assertRedirect('/');
        $this->post('/install/finish')->assertNotFound();

        // Phone login matches across duplicate-phone candidates if legacy duplicates exist,
        // while validation prevents new duplicate phones.
        User::query()->create([
            'name' => 'Legacy One',
            'email' => 'legacy1@shop.com',
            'phone' => '9999900001',
            'password' => 'FirstPass123',
            'role_type' => UserRole::SUPER_ADMIN->value,
            'status' => 'active',
        ]);
        User::query()->create([
            'name' => 'Legacy Two',
            'email' => 'legacy2@shop.com',
            'phone' => '9999900001',
            'password' => 'SecondPass123',
            'role_type' => UserRole::SUPER_ADMIN->value,
            'status' => 'active',
        ]);

        $authUser = app(CredentialAuthService::class)->authenticate('9999900001', 'SecondPass123');
        $this->assertSame('legacy2@shop.com', $authUser->email);

        $this->post('/register', [
            'owner_name' => 'Dup Phone',
            'shop_name' => 'Dup Shop',
            'email' => 'dup@shop.com',
            'phone' => '9999900001',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertSessionHasErrors('phone');

        // Verify updateEnv regex backreference escaping directly.
        $controller = new InstallController();
        $method = new ReflectionMethod($controller, 'updateEnv');
        $tempEnv = base_path('.env.test_backup_'.uniqid());
        $originalEnv = file_exists(base_path('.env')) ? file_get_contents(base_path('.env')) : null;
        try {
            file_put_contents(base_path('.env'), "DB_PASSWORD=\n");
            $method->invoke($controller, ['DB_PASSWORD' => 'P@ss$1word\\2']);
            $written = file_get_contents(base_path('.env'));
            $this->assertStringContainsString('DB_PASSWORD="P@ss\$1word\\\\2"', (string) $written);
        } finally {
            if ($originalEnv !== null) {
                file_put_contents(base_path('.env'), $originalEnv);
            }
            @unlink($tempEnv);
        }
    }
}
