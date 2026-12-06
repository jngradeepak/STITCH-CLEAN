<?php

namespace Tests\Feature;

use App\Modules\AuthTenant\Enums\UserRole;
use App\Modules\AuthTenant\Services\ShopOnboardingService;
use App\Modules\AuthTenant\Services\StaffManagementService;
use App\Modules\Catalog\Models\Service;
use App\Modules\OrdersPOS\Enums\OrderStatus;
use App\Modules\OrdersPOS\Services\OrderBookingService;
use App\Modules\WorkshopKarigar\Models\KarigarAssignment;
use App\Modules\WorkshopKarigar\Services\WorkshopService;
use Database\Seeders\StitchCleanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WorkshopAndReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StitchCleanSeeder::class);
    }

    public function test_karigar_assignment_wage_ledger_payout_and_reports_work(): void
    {
        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Owner',
            'shop_name' => 'Sirsa Boutique',
            'email' => 'owner@sirsaboutique.in',
            'phone' => '9876543210',
            'password' => 'Password123',
        ]);

        $karigarMembership = app(StaffManagementService::class)->addStaffMember($shop['company']->id, [
            'name' => 'Master Salim',
            'email' => 'salim@sirsaboutique.in',
            'phone' => '9876501111',
            'password' => 'Password123',
            'role_name' => UserRole::MASTER_KARIGAR->value,
            'wage_type' => 'piece_rate',
        ]);

        $this->actingAs($shop['user']);

        $shirtService = Service::withoutGlobalScopes()
            ->where('company_id', $shop['company']->id)
            ->where('name', 'Shirt Stitching')
            ->firstOrFail();

        $order = app(OrderBookingService::class)->book([
            'customer_name' => 'Gaurav',
            'customer_phone' => '9812340000',
            'delivery_date' => now()->toDateString(),
            'advance_amount' => 300,
            'payment_mode' => 'upi',
            'items' => [
                [
                    'service_id' => $shirtService->id,
                    'quantity' => 2,
                ],
            ],
        ], $shop['user']->id);

        $item = $order->items->firstOrFail();

        // Assign 2 shirts to Master Salim (default wage = 180 * 2 = 360).
        $this->post("/workshop/items/{$item->id}/assign", [
            'karigar_id' => $karigarMembership->user_id,
            'stage' => 'stitching',
        ])->assertRedirect();

        $assignment = KarigarAssignment::withoutGlobalScopes()->firstOrFail();
        $this->assertSame('360.00', $assignment->wage_amount);

        // Karigar marks own assignment completed.
        $this->actingAs($karigarMembership->user);
        $this->get('/workshop')->assertOk()->assertSee('ORD-1001-1/1');
        $this->get('/reports')->assertForbidden();
        $this->patch("/workshop/assignments/{$assignment->id}/complete")->assertRedirect();

        $this->assertSame('completed', $assignment->fresh()->status);

        // Owner records partial payout of 200 (net payable = 160) & checks reports + Excel exports.
        $this->actingAs($shop['user']);
        $this->post('/workshop/payouts', [
            'karigar_id' => $karigarMembership->user_id,
            'amount' => 200,
            'payment_mode' => 'cash',
            'notes' => 'Advance',
        ])->assertRedirect('/workshop/wages');

        $this->get('/workshop/wages')
            ->assertOk()
            ->assertSee('Master Salim')
            ->assertSee('360.00')
            ->assertSee('200.00')
            ->assertSee('160.00');

        // Barcode scan advances item to Ready for Delivery.
        $this->post('/workshop/scan-stage', [
            'code' => $item->item_tag_code,
            'status' => OrderStatus::READY_FOR_DELIVERY->value,
        ])->assertRedirect();

        $this->assertSame(OrderStatus::READY_FOR_DELIVERY->value, $order->fresh()->status);

        // Reports UI + Excel downloads + API summary.
        $this->get('/reports')
            ->assertOk()
            ->assertSee('300.00')
            ->assertSee('Master Salim');

        $this->get('/reports/export/sales')->assertOk();
        $this->get('/reports/export/karigars')->assertOk();

        Sanctum::actingAs($shop['user']);
        $this->getJson('/api/v1/reports/summary')
            ->assertOk()
            ->assertJsonPath('collection.total_collected', 300)
            ->assertJsonPath('collection.by_mode.upi', 300);

        // Karigar API board must only show items assigned to that karigar.
        $otherKarigar = app(StaffManagementService::class)->addStaffMember($shop['company']->id, [
            'name' => 'Master Kabir',
            'email' => 'kabir@sirsaboutique.in',
            'phone' => '9876502222',
            'password' => 'Password123',
            'role_name' => UserRole::MASTER_KARIGAR->value,
            'wage_type' => 'piece_rate',
        ]);

        Sanctum::actingAs($karigarMembership->user);
        $this->getJson('/api/v1/workshop/board')
            ->assertOk()
            ->assertJsonCount(1, 'items');

        Sanctum::actingAs($otherKarigar->user);
        $this->getJson('/api/v1/workshop/board')
            ->assertOk()
            ->assertJsonCount(0, 'items');
    }

    public function test_workshop_board_hides_completed_and_ready_items_from_primary_assign_queue(): void
    {
        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Owner',
            'shop_name' => 'Royal Stitch',
            'email' => 'owner@royalstitch.in',
            'phone' => '9876543211',
            'password' => 'Password123',
        ]);

        $karigar = app(StaffManagementService::class)->addStaffMember($shop['company']->id, [
            'name' => 'Master Salim',
            'email' => 'salim@royalstitch.in',
            'phone' => '9876501112',
            'password' => 'Password123',
            'role_name' => UserRole::MASTER_KARIGAR->value,
            'wage_type' => 'piece_rate',
        ]);

        $shirtService = Service::withoutGlobalScopes()
            ->where('company_id', $shop['company']->id)
            ->where('name', 'Shirt Stitching')
            ->firstOrFail();

        $order = app(OrderBookingService::class)->book([
            'customer_name' => 'Sunita Devi',
            'customer_phone' => '9812340001',
            'delivery_date' => now()->toDateString(),
            'advance_amount' => 100,
            'payment_mode' => 'cash',
            'items' => [
                ['service_id' => $shirtService->id, 'quantity' => 1],
            ],
        ], $shop['user']->id);

        $item = $order->items->firstOrFail();

        $this->actingAs($shop['user']);
        $this->post("/workshop/items/{$item->id}/assign", [
            'karigar_id' => $karigar->user_id,
            'stage' => 'stitching',
        ])->assertRedirect();

        $assignment = KarigarAssignment::withoutGlobalScopes()->firstOrFail();

        $this->get('/workshop')
            ->assertOk()
            ->assertSee('In-Progress Jobs (1)')
            ->assertSee('Completed Jobs (0)')
            ->assertSee('Assigned to');

        $this->actingAs($karigar->user);
        $this->patch("/workshop/assignments/{$assignment->id}/complete")->assertRedirect();

        $this->actingAs($shop['user']);
        $this->get('/workshop')
            ->assertOk()
            ->assertSee('In-Progress Jobs (0)')
            ->assertSee('Completed Jobs (1)')
            ->assertSee('Karigar work completed')
            ->assertSee('Mark Ready for Delivery');

        $this->post('/workshop/scan-stage', [
            'code' => $item->item_tag_code,
            'status' => OrderStatus::READY_FOR_DELIVERY->value,
        ])->assertRedirect();

        $this->get('/workshop')
            ->assertOk()
            ->assertSee('No active garments in workshop queue.');
    }

    public function test_monthly_salary_staff_credit_and_payout_ledger_work(): void
    {
        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Owner',
            'shop_name' => 'Monthly Payroll Boutique',
            'email' => 'owner@monthlypayroll.in',
            'phone' => '9876543299',
            'password' => 'Password123',
        ]);

        $counterMembership = app(StaffManagementService::class)->addStaffMember($shop['company']->id, [
            'name' => 'Priya Manager',
            'email' => 'priya@monthlypayroll.in',
            'phone' => '9876503333',
            'password' => 'Password123',
            'role_name' => UserRole::COUNTER_STAFF->value,
            'wage_type' => 'monthly',
            'monthly_salary' => 15000,
        ]);

        $this->actingAs($shop['user']);

        $this->post('/workshop/wages/credit-monthly', [
            'user_id' => $counterMembership->user_id,
            'salary_month' => '2026-12',
            'notes' => 'Dec salary',
        ])->assertRedirect('/workshop/wages');

        // Re-submitting the same month must not double-credit.
        $this->post('/workshop/wages/credit-monthly', [
            'user_id' => $counterMembership->user_id,
            'salary_month' => '2026-12',
        ])->assertRedirect('/workshop/wages');

        $this->post('/workshop/payouts', [
            'karigar_id' => $counterMembership->user_id,
            'amount' => 5000,
            'payment_mode' => 'upi',
            'paid_at' => '2026-12-01',
            'notes' => 'Salary advance',
        ])->assertRedirect('/workshop/wages');

        $this->get('/workshop/wages')
            ->assertOk()
            ->assertDontSee('Shop owner')
            ->assertSee('Priya Manager')
            ->assertSee('01 Dec 2026')
            ->assertSee('Monthly')
            ->assertSee('15,000.00')
            ->assertSee('5,000.00')
            ->assertSee('10,000.00');

        Sanctum::actingAs($shop['user']);
        $this->postJson('/api/v1/workshop/wages/credit-monthly', [
            'salary_month' => '2027-01',
        ])->assertCreated()->assertJsonCount(1, 'credits');
    }

    public function test_auto_monthly_credit_absent_days_deduction_and_staff_my_wages_work(): void
    {
        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Owner',
            'shop_name' => 'Auto Salary Tailors',
            'email' => 'owner@autosalary.in',
            'phone' => '9876543288',
            'password' => 'Password123',
        ]);

        $counterMembership = app(StaffManagementService::class)->addStaffMember($shop['company']->id, [
            'name' => 'Neha Counter',
            'email' => 'neha@autosalary.in',
            'phone' => '9876504444',
            'password' => 'Password123',
            'role_name' => UserRole::COUNTER_STAFF->value,
            'wage_type' => 'monthly',
            'monthly_salary' => 15000,
        ]);

        // Scheduled monthly salary command credits the current month cleanly without duplicating on page views.
        $this->artisan('wages:credit-monthly')->assertExitCode(0);

        // Staff member logs in and opens My Salary / Wages.
        $this->actingAs($counterMembership->user);
        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('My Salary')
            ->assertSee('15,000.00');

        $this->get('/workshop/my-wages')
            ->assertOk()
            ->assertSee('Neha Counter')
            ->assertSee(now()->format('Y-m'))
            ->assertSee('15,000.00');

        Sanctum::actingAs($counterMembership->user);
        $this->getJson('/api/v1/workshop/my-wages')
            ->assertOk()
            ->assertJsonPath('statement.wage_type', 'monthly')
            ->assertJsonPath('statement.earned_wages', 15000);

        // Owner deducts 3 absent days for a 30-day month (2026-11): 15000 / 30 * 3 = 1500 deduction => 13500 credited.
        $this->actingAs($shop['user']);
        $this->post('/workshop/wages/credit-monthly', [
            'user_id' => $counterMembership->user_id,
            'salary_month' => '2026-11',
            'absent_days' => 3,
            'notes' => '3 leaves in Nov',
        ])->assertRedirect('/workshop/wages');

        $this->assertDatabaseHas('staff_salary_credits', [
            'user_id' => $counterMembership->user_id,
            'salary_month' => '2026-11',
            'base_salary' => '15000.00',
            'working_days' => 30,
            'absent_days' => '3.00',
            'deduction_amount' => '1500.00',
            'amount' => '13500.00',
        ]);

        // Updating absent days on an already-credited month recalculates the credit.
        $this->post('/workshop/wages/credit-monthly', [
            'user_id' => $counterMembership->user_id,
            'salary_month' => '2026-11',
            'absent_days' => 1,
        ])->assertRedirect('/workshop/wages');

        $this->assertDatabaseHas('staff_salary_credits', [
            'user_id' => $counterMembership->user_id,
            'salary_month' => '2026-11',
            'absent_days' => '1.00',
            'deduction_amount' => '500.00',
            'amount' => '14500.00',
        ]);

        // Staff sees the updated deduction & net payable on My Salary / Wages.
        $this->actingAs($counterMembership->user);
        $this->get('/workshop/my-wages')
            ->assertOk()
            ->assertSee('2026-11')
            ->assertSee('500.00')
            ->assertSee('14,500.00')
            ->assertSee('29,500.00');

        // Assigning a workshop piece to a Monthly staff member must NOT add per-piece wage.
        $shirtService = Service::withoutGlobalScopes()
            ->where('company_id', $shop['company']->id)
            ->where('name', 'Shirt Stitching')
            ->firstOrFail();

        $order = app(OrderBookingService::class)->book([
            'customer_name' => 'Aman',
            'customer_phone' => '9812349999',
            'delivery_date' => now()->toDateString(),
            'advance_amount' => 100,
            'payment_mode' => 'cash',
            'items' => [
                ['service_id' => $shirtService->id, 'quantity' => 1],
            ],
        ], $shop['user']->id);

        $this->actingAs($shop['user']);
        $this->post("/workshop/items/{$order->items->firstOrFail()->id}/assign", [
            'karigar_id' => $counterMembership->user_id,
            'stage' => 'stitching',
            'wage_amount' => 180,
        ])->assertRedirect();

        $monthlyAssignment = KarigarAssignment::withoutGlobalScopes()
            ->where('karigar_id', $counterMembership->user_id)
            ->firstOrFail();
        $this->assertSame('0.00', $monthlyAssignment->wage_amount);

        app(WorkshopService::class)->completeAssignment($monthlyAssignment, $shop['user']->id);

        Sanctum::actingAs($counterMembership->user);
        $this->getJson('/api/v1/workshop/my-wages')
            ->assertOk()
            ->assertJsonPath('statement.piece_wages', 0)
            ->assertJsonPath('statement.earned_wages', 29500);
    }

    public function test_workshop_board_displays_assignment_action_history_and_filters(): void
    {
        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Owner',
            'shop_name' => 'Action Tracker Boutique',
            'email' => 'owner@actiontracker.in',
            'phone' => '9876543277',
            'password' => 'Password123',
        ]);

        $karigarOne = app(StaffManagementService::class)->addStaffMember($shop['company']->id, [
            'name' => 'Karigar Imran',
            'email' => 'imran@actiontracker.in',
            'phone' => '9876505555',
            'password' => 'Password123',
            'role_name' => UserRole::MASTER_KARIGAR->value,
            'wage_type' => 'piece_rate',
        ]);

        $karigarTwo = app(StaffManagementService::class)->addStaffMember($shop['company']->id, [
            'name' => 'Karigar Bilal',
            'email' => 'bilal@actiontracker.in',
            'phone' => '9876506666',
            'password' => 'Password123',
            'role_name' => UserRole::MASTER_KARIGAR->value,
            'wage_type' => 'piece_rate',
        ]);

        $shirtService = Service::withoutGlobalScopes()
            ->where('company_id', $shop['company']->id)
            ->where('name', 'Shirt Stitching')
            ->firstOrFail();

        $orderOne = app(OrderBookingService::class)->book([
            'customer_name' => 'Rohan Mehta',
            'customer_phone' => '9812347777',
            'delivery_date' => now()->toDateString(),
            'advance_amount' => 200,
            'payment_mode' => 'cash',
            'items' => [
                ['service_id' => $shirtService->id, 'quantity' => 1],
            ],
        ], $shop['user']->id);

        $orderTwo = app(OrderBookingService::class)->book([
            'customer_name' => 'Sonia Kapoor',
            'customer_phone' => '9812348888',
            'delivery_date' => now()->toDateString(),
            'advance_amount' => 200,
            'payment_mode' => 'cash',
            'items' => [
                ['service_id' => $shirtService->id, 'quantity' => 1],
            ],
        ], $shop['user']->id);

        $itemOne = $orderOne->items->firstOrFail();
        $itemTwo = $orderTwo->items->firstOrFail();

        $this->actingAs($shop['user']);
        $this->post("/workshop/items/{$itemOne->id}/assign", [
            'karigar_id' => $karigarOne->user_id,
            'stage' => 'stitching',
        ])->assertRedirect();

        $this->post("/workshop/items/{$itemTwo->id}/assign", [
            'karigar_id' => $karigarTwo->user_id,
            'stage' => 'cutting',
        ])->assertRedirect();

        $assignmentOne = KarigarAssignment::withoutGlobalScopes()
            ->where('karigar_id', $karigarOne->user_id)
            ->firstOrFail();

        $this->actingAs($karigarOne->user);
        $this->patch("/workshop/assignments/{$assignmentOne->id}/complete")->assertRedirect();

        $this->actingAs($shop['user']);
        $this->get('/workshop')
            ->assertOk()
            ->assertSee('Workshop Garments &amp; Assigned Jobs', false)
            ->assertSee('Karigar Imran')
            ->assertSee('Completed by Worker')
            ->assertSee('Karigar completed stitching.')
            ->assertSee('Karigar Bilal')
            ->assertSee('In Progress');

        $this->get('/workshop?worker_id='.$karigarOne->user_id.'&job_status=completed')
            ->assertOk()
            ->assertSeeText('Rohan Mehta')
            ->assertDontSeeText('Sonia Kapoor');

        $this->get('/workshop?q='.urlencode($itemTwo->item_tag_code))
            ->assertOk()
            ->assertSeeText('Sonia Kapoor')
            ->assertDontSeeText('Rohan Mehta');
    }
}
