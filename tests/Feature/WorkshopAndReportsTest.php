<?php

namespace Tests\Feature;

use App\Modules\AuthTenant\Enums\UserRole;
use App\Modules\AuthTenant\Services\ShopOnboardingService;
use App\Modules\AuthTenant\Services\StaffManagementService;
use App\Modules\Catalog\Models\Service;
use App\Modules\OrdersPOS\Enums\OrderStatus;
use App\Modules\OrdersPOS\Services\OrderBookingService;
use App\Modules\WorkshopKarigar\Models\KarigarAssignment;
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
}
