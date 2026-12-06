<?php

namespace Tests\Feature;

use App\Modules\AuthTenant\Enums\UserRole;
use App\Modules\AuthTenant\Services\ShopOnboardingService;
use App\Modules\AuthTenant\Services\StaffManagementService;
use App\Modules\Catalog\Models\Service;
use App\Modules\Customers\Models\Customer;
use App\Modules\OrdersPOS\Enums\OrderStatus;
use App\Modules\OrdersPOS\Models\Order;
use App\Modules\OrdersPOS\Services\OrderBookingService;
use App\Modules\OrdersPOS\Services\OrderStatusAndPaymentService;
use Database\Seeders\StitchCleanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PendingMvpFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StitchCleanSeeder::class);
    }

    public function test_order_photos_public_tracking_and_order_deletion_work(): void
    {
        Storage::fake('public');

        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Owner One',
            'shop_name' => 'Royal Boutique',
            'email' => 'owner1@royal.in',
            'phone' => '9876543210',
            'password' => 'Password123',
        ]);

        $this->actingAs($shop['user']);

        $photo = UploadedFile::fake()->image('stain.jpg', 400, 400);

        $order = app(OrderBookingService::class)->book(
            [
                'customer_name' => 'Aman Verma',
                'customer_phone' => '9812345001',
                'advance_amount' => 0,
                'payment_mode' => 'cash',
                'items' => [
                    [
                        'garment_name' => 'Silk Kurta',
                        'service_type' => 'dry_clean',
                        'quantity' => 1,
                        'unit_price' => 350,
                        'stain_notes' => 'Oil spot',
                        'photo_type' => 'stain_before',
                    ],
                ],
            ],
            $shop['user']->id,
            [0 => [$photo]]
        );

        $photoPath = $order->items->first()->photos->first()->file_path;
        Storage::disk('public')->assertExists($photoPath);

        $this->get('/orders')
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee(route('orders.destroy', $order), false)
            ->assertSeeInOrder(['Open', 'Delete']);

        $this->get("/orders/{$order->id}")
            ->assertOk()
            ->assertSee($photoPath)
            ->assertSee('Status Timeline')
            ->assertSee('Customer Track Link')
            ->assertSee('Delete Order');

        // Public tracking works without authentication and blocks tampered tokens.
        auth()->logout();

        $this->get($order->trackingUrl())
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Royal Boutique')
            ->assertSee('Silk Kurta');

        $this->get("/track/{$order->id}/invalidtoken123456")->assertNotFound();

        // Counter staff cannot delete orders; Shop Owner can delete unpaid/unassigned order.
        $staff = app(StaffManagementService::class)->addStaffMember($shop['company']->id, [
            'name' => 'Counter User',
            'email' => 'counter1@royal.in',
            'phone' => '9811111222',
            'password' => 'Password123',
            'role_name' => UserRole::COUNTER_STAFF->value,
        ]);

        $this->actingAs($staff->user);
        $this->get('/orders')
            ->assertOk()
            ->assertDontSee('name="_method" value="DELETE"', false);
        $this->delete("/orders/{$order->id}")->assertForbidden();

        $this->actingAs($shop['user']);
        $this->delete("/orders/{$order->id}")->assertRedirect('/orders');

        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
        Storage::disk('public')->assertMissing($photoPath);
    }

    public function test_customer_order_history_delete_and_catalog_crud_work(): void
    {
        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Catalog Owner',
            'shop_name' => 'Apex Tailors',
            'email' => 'apex@tailors.in',
            'phone' => '9876501111',
            'password' => 'Password123',
        ]);

        $this->actingAs($shop['user']);

        $service = Service::query()->firstOrFail();

        $this->put("/catalog/services/{$service->id}", [
            'category_id' => $service->category_id,
            'name' => 'Updated Service Name',
            'base_price' => 450,
            'urgent_price' => 650,
            'default_karigar_wage' => 150,
            'turnaround_days' => 4,
        ])->assertRedirect('/catalog');

        $this->assertDatabaseHas('services', [
            'id' => $service->id,
            'name' => 'Updated Service Name',
            'base_price' => 450,
        ]);

        $customerWithOrder = Customer::query()->create([
            'name' => 'Rohit',
            'phone' => '9800001111',
        ]);

        $order = app(OrderBookingService::class)->book([
            'customer_id' => $customerWithOrder->id,
            'items' => [
                [
                    'service_id' => $service->id,
                    'garment_name' => 'Updated Service Name',
                    'quantity' => 1,
                    'unit_price' => 450,
                ],
            ],
        ], $shop['user']->id);

        $this->get("/customers/{$customerWithOrder->id}")
            ->assertOk()
            ->assertSee('Order History')
            ->assertSee($order->order_number);

        // Customer with order & service used in order cannot be deleted.
        $this->delete("/customers/{$customerWithOrder->id}")->assertSessionHasErrors('customer');
        $this->delete("/catalog/services/{$service->id}")->assertSessionHasErrors('service');

        // Unused customer and unused service can be deleted.
        $unusedCustomer = Customer::query()->create([
            'name' => 'Temp Customer',
            'phone' => '9800002222',
        ]);
        $this->delete("/customers/{$unusedCustomer->id}")->assertRedirect('/customers');
        $this->assertDatabaseMissing('customers', ['id' => $unusedCustomer->id]);

        $unusedService = Service::query()->create([
            'category_id' => $service->category_id,
            'name' => 'Unused Service',
            'base_price' => 100,
            'urgent_price' => 150,
            'default_karigar_wage' => 40,
            'turnaround_days' => 2,
            'status' => 'active',
        ]);
        $this->delete("/catalog/services/{$unusedService->id}")->assertRedirect('/catalog');
        $this->assertDatabaseMissing('services', ['id' => $unusedService->id]);
    }

    public function test_delivery_desk_dashboard_widgets_and_locale_switcher_work(): void
    {
        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Delivery Owner',
            'shop_name' => 'Fast DryClean',
            'email' => 'fast@dryclean.in',
            'phone' => '9876502222',
            'password' => 'Password123',
        ]);

        $delivery = app(StaffManagementService::class)->addStaffMember($shop['company']->id, [
            'name' => 'Raju Delivery',
            'email' => 'raju@dryclean.in',
            'phone' => '9811122334',
            'password' => 'Password123',
            'role_name' => UserRole::DELIVERY_STAFF->value,
        ]);

        $karigar = app(StaffManagementService::class)->addStaffMember($shop['company']->id, [
            'name' => 'Master Ali',
            'email' => 'ali@dryclean.in',
            'phone' => '9811122335',
            'password' => 'Password123',
            'role_name' => UserRole::MASTER_KARIGAR->value,
        ]);

        $this->actingAs($shop['user']);

        $order = app(OrderBookingService::class)->book([
            'customer_name' => 'Neha',
            'customer_phone' => '9822233344',
            'delivery_date' => now()->subDay()->toDateString(),
            'advance_amount' => 100,
            'payment_mode' => 'cash',
            'items' => [
                ['garment_name' => 'Blazer', 'service_type' => 'dry_clean', 'quantity' => 1, 'unit_price' => 500],
            ],
        ], $shop['user']->id);

        // Dashboard shows Today's Collection & Overdue Orders widget.
        $this->get('/dashboard')
            ->assertOk()
            ->assertSee("Today's Collection", false)
            ->assertSee('Overdue Orders (1)')
            ->assertSee($order->order_number);

        // Locale switcher changes UI sidebar labels to Hindi.
        $this->post('/locale', ['locale' => 'hi'])->assertRedirect();
        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('डैशबोर्ड')
            ->assertSee('डिलीवरी');

        app(OrderStatusAndPaymentService::class)->updateStatus(
            $order,
            OrderStatus::READY_FOR_DELIVERY,
            'R-5',
            null,
            $shop['user']->id
        );

        // Karigar is blocked from Delivery Desk; Delivery Staff can collect balance & mark delivered.
        $this->actingAs($karigar->user);
        $this->get('/deliveries')->assertForbidden();

        $this->actingAs($delivery->user);
        $this->get('/deliveries')
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('R-5');

        $this->post("/deliveries/{$order->id}/complete", [
            'collect_amount' => 400,
            'payment_mode' => 'upi',
            'notes' => 'Handed over at doorstep',
        ])->assertRedirect('/deliveries');

        $freshOrder = Order::query()->findOrFail($order->id);
        $this->assertSame(OrderStatus::DELIVERED->value, $freshOrder->status);
        $this->assertSame('0.00', (string) $freshOrder->balance_amount);
    }

    public function test_unified_delivery_order_list_assign_and_assigned_user_status_updates_work(): void
    {
        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Owner',
            'shop_name' => 'Unified Delivery Desk',
            'email' => 'owner@unifieddesk.in',
            'phone' => '9876540011',
            'password' => 'Password123',
        ]);

        $riderOne = app(StaffManagementService::class)->addStaffMember($shop['company']->id, [
            'name' => 'Rider Arjun',
            'email' => 'arjun@unifieddesk.in',
            'phone' => '9876540022',
            'password' => 'Password123',
            'role_name' => UserRole::DELIVERY_STAFF->value,
            'wage_type' => 'monthly',
            'monthly_salary' => 12000,
        ]);

        $counterStaff = app(StaffManagementService::class)->addStaffMember($shop['company']->id, [
            'name' => 'Counter Meera',
            'email' => 'meera@unifieddesk.in',
            'phone' => '9876540033',
            'password' => 'Password123',
            'role_name' => UserRole::COUNTER_STAFF->value,
            'wage_type' => 'monthly',
            'monthly_salary' => 14000,
        ]);

        $orderOne = app(OrderBookingService::class)->book([
            'customer_name' => 'Vikram Rao',
            'customer_phone' => '9812341111',
            'delivery_date' => now()->toDateString(),
            'advance_amount' => 100,
            'payment_mode' => 'cash',
            'items' => [
                ['garment_name' => 'Kurta', 'service_type' => 'tailoring', 'quantity' => 1, 'unit_price' => 600],
            ],
        ], $shop['user']->id);

        $orderTwo = app(OrderBookingService::class)->book([
            'customer_name' => 'Pooja Nair',
            'customer_phone' => '9812342222',
            'delivery_date' => now()->toDateString(),
            'advance_amount' => 100,
            'payment_mode' => 'cash',
            'items' => [
                ['garment_name' => 'Saree', 'service_type' => 'dry_clean', 'quantity' => 1, 'unit_price' => 400],
            ],
        ], $shop['user']->id);

        $this->actingAs($shop['user']);
        $this->get('/deliveries')
            ->assertOk()
            ->assertSee($orderOne->order_number)
            ->assertSee($orderTwo->order_number)
            ->assertSee('data-action-menu-toggle', false);

        // Assign Order 1 to Counter Meera and Order 2 to Rider Arjun.
        $this->post("/deliveries/{$orderOne->id}/assign", [
            'assigned_to' => $counterStaff->user_id,
            'notes' => 'Follow up on fitting',
        ])->assertRedirect('/deliveries');

        $this->post("/deliveries/{$orderTwo->id}/assign", [
            'assigned_to' => $riderOne->user_id,
            'notes' => 'Pickup ready',
        ])->assertRedirect('/deliveries');

        // Counter Meera opens /deliveries and sees only Order 1, then updates its status.
        session()->forget('status');
        $this->actingAs($counterStaff->user);
        $this->get('/deliveries')
            ->assertOk()
            ->assertSee($orderOne->order_number)
            ->assertSee('Vikram Rao')
            ->assertDontSee('Pooja Nair');

        $this->patch("/deliveries/{$orderOne->id}/status", [
            'status' => OrderStatus::READY_FOR_DELIVERY->value,
            'rack_location' => 'R-9',
            'notes' => 'Pressed and packed by Meera',
        ])->assertRedirect('/deliveries');

        // Rider Arjun sees Order 2 only (since Order 1 is assigned to Meera).
        session()->forget('status');
        $this->actingAs($riderOne->user);
        $this->get('/deliveries')
            ->assertOk()
            ->assertSee($orderTwo->order_number)
            ->assertSee('Pooja Nair')
            ->assertDontSee('Vikram Rao');

        // Owner sees the updated status, rack, and Meera's action note right in the same table.
        $this->actingAs($shop['user']);
        $this->get('/deliveries')
            ->assertOk()
            ->assertSee('Ready for Delivery')
            ->assertSee('R-9')
            ->assertSee('Pressed and packed by Meera')
            ->assertSee('Counter Meera');
    }
}
