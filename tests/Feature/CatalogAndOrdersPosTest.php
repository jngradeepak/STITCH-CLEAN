<?php

namespace Tests\Feature;

use App\Modules\AuthTenant\Services\ShopOnboardingService;
use App\Modules\Catalog\Models\Service;
use App\Modules\Customers\Models\Customer;
use App\Modules\Measurements\Models\CustomerMeasurement;
use App\Modules\Measurements\Models\MeasurementTemplate;
use App\Modules\OrdersPOS\Enums\OrderStatus;
use App\Modules\OrdersPOS\Models\Order;
use Database\Seeders\StitchCleanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CatalogAndOrdersPosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StitchCleanSeeder::class);
    }

    public function test_onboarding_seeds_catalog_and_owner_can_book_mixed_pos_order(): void
    {
        Storage::fake('public');

        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Master Deepak',
            'shop_name' => 'Sirsa Stitch & Clean',
            'email' => 'deepak@stitchclean.in',
            'phone' => '9876543210',
            'password' => 'Password123',
            'tax_mode' => 'non_gst',
            'invoice_prefix' => 'SSC',
        ]);

        $this->actingAs($shop['user']);

        $this->get('/catalog')
            ->assertOk()
            ->assertSee('Shirt Stitching')
            ->assertSee('Coat / Blazer Dry Clean');

        $customer = Customer::query()->create([
            'company_id' => $shop['company']->id,
            'name' => 'Harish Sharma',
            'phone' => '9812398123',
        ]);

        $shirtTemplate = MeasurementTemplate::withoutGlobalScopes()
            ->where('company_id', $shop['company']->id)
            ->where('garment_name', 'Shirt')
            ->firstOrFail();

        $measurement = CustomerMeasurement::query()->create([
            'company_id' => $shop['company']->id,
            'customer_id' => $customer->id,
            'template_id' => $shirtTemplate->id,
            'profile_label' => 'Self',
            'measurements_json' => ['Length' => '28', 'Chest' => '40'],
            'unit' => 'in',
        ]);

        $shirtService = Service::withoutGlobalScopes()
            ->where('company_id', $shop['company']->id)
            ->where('name', 'Shirt Stitching')
            ->firstOrFail();

        $coatCleanService = Service::withoutGlobalScopes()
            ->where('company_id', $shop['company']->id)
            ->where('name', 'Coat / Blazer Dry Clean')
            ->firstOrFail();

        $stainPhoto = UploadedFile::fake()->image('collar-stain.jpg', 800, 600);

        $response = $this->post('/pos', [
            'customer_id' => $customer->id,
            'delivery_date' => now()->addDays(4)->toDateString(),
            'is_urgent' => false,
            'discount' => 50,
            'advance_amount' => 200,
            'payment_mode' => 'upi',
            'items' => [
                [
                    'service_id' => $shirtService->id,
                    'customer_measurement_id' => $measurement->id,
                    'garment_name' => 'Formal Shirt',
                    'quantity' => 2,
                    'addon_price' => 0,
                    'instructions' => 'Cutaway collar',
                ],
                [
                    'service_id' => $coatCleanService->id,
                    'garment_name' => 'Navy Blazer',
                    'quantity' => 1,
                    'addon_price' => 0,
                    'stain_notes' => 'Tea stain on lapel',
                    'photos' => [$stainPhoto],
                ],
            ],
        ]);

        $order = Order::withoutGlobalScopes()->where('company_id', $shop['company']->id)->firstOrFail();
        $response->assertRedirect("/orders/{$order->id}");

        // 2 * 350 + 1 * 250 = 950 subtotal; -50 discount = 900 total; 200 paid; 700 due.
        $this->assertSame('SSC-1001', $order->order_number);
        $this->assertSame('950.00', $order->subtotal);
        $this->assertSame('900.00', $order->total_amount);
        $this->assertSame('200.00', $order->paid_amount);
        $this->assertSame('700.00', $order->balance_amount);
        $this->assertSame(1, $customer->fresh()->total_orders);

        $items = $order->items()->orderBy('id')->get();
        $this->assertCount(2, $items);
        $this->assertSame('SSC-1001-1/2', $items[0]->item_tag_code);
        $this->assertSame('SSC-1001-2/2', $items[1]->item_tag_code);
        $this->assertSame('40', $items[0]->measurement_snapshot_json['values']['Chest']);
        $this->assertCount(1, $items[1]->photos);

        // Mutating saved measurement later must not alter the booked order snapshot.
        $measurement->update(['measurements_json' => ['Length' => '29', 'Chest' => '42']]);
        $this->assertSame('40', $items[0]->fresh()->measurement_snapshot_json['values']['Chest']);

        // Collect remaining balance and update status + rack.
        $this->post("/orders/{$order->id}/payments", [
            'amount' => 700,
            'payment_mode' => 'cash',
        ])->assertRedirect("/orders/{$order->id}");

        $this->patch("/orders/{$order->id}/status", [
            'status' => OrderStatus::READY_FOR_DELIVERY->value,
            'rack_location' => 'R-05',
            'notes' => 'Pressed and packed',
        ])->assertRedirect("/orders/{$order->id}");

        $order->refresh();
        $this->assertSame('0.00', $order->balance_amount);
        $this->assertSame(OrderStatus::READY_FOR_DELIVERY->value, $order->status);
        $this->assertSame('R-05', $order->rack_location);
    }

    public function test_pos_supports_walk_in_customer_and_cross_tenant_isolation(): void
    {
        $onboarding = app(ShopOnboardingService::class);

        $shopA = $onboarding->registerShop([
            'owner_name' => 'Shop A',
            'shop_name' => 'Alpha Tailors',
            'email' => 'alpha@tailor.in',
            'phone' => '9111100001',
            'password' => 'Password123',
        ]);

        $shopB = $onboarding->registerShop([
            'owner_name' => 'Shop B',
            'shop_name' => 'Beta Tailors',
            'email' => 'beta@tailor.in',
            'phone' => '9111100002',
            'password' => 'Password123',
        ]);

        Sanctum::actingAs($shopA['user']);

        $res = $this->postJson('/api/v1/orders', [
            'customer_name' => 'Walk-in Guest',
            'customer_phone' => '9555544444',
            'advance_amount' => 100,
            'payment_mode' => 'cash',
            'items' => [
                [
                    'garment_name' => 'Custom Kurta',
                    'service_type' => 'tailoring',
                    'quantity' => 1,
                    'unit_price' => 500,
                ],
            ],
        ])->assertCreated()
            ->assertJsonPath('order.order_number', 'ORD-1001')
            ->assertJsonPath('order.items.0.item_tag_code', 'ORD-1001-1/1');

        $orderId = $res->json('order.id');

        Sanctum::actingAs($shopB['user']);
        $this->getJson("/api/v1/orders/{$orderId}")->assertNotFound();
    }

    public function test_pos_view_renders_and_handles_non_contiguous_item_photos_and_extra_fields(): void
    {
        Storage::fake('public');

        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Owner POS',
            'shop_name' => 'Royal Stitch',
            'email' => 'owner@royalstitch.in',
            'phone' => '9876500001',
            'password' => 'Password123',
            'tax_mode' => 'gst',
            'invoice_prefix' => 'RS',
        ]);

        $this->actingAs($shop['user']);

        $this->get('/pos')
            ->assertOk()
            ->assertSee('Customer &amp; Schedule', false)
            ->assertSee('Garments &amp; Services', false)
            ->assertSee('Billing &amp; Payment', false)
            ->assertSee('Book Order &amp; Generate Tags', false);

        $shirtService = Service::withoutGlobalScopes()
            ->where('company_id', $shop['company']->id)
            ->where('name', 'Shirt Stitching')
            ->firstOrFail();

        $photo = UploadedFile::fake()->image('sleeve-stain.jpg', 600, 600);

        $response = $this->post('/pos', [
            'customer_name' => 'Walk-in Client',
            'customer_phone' => '9888877777',
            'branch_id' => $shop['branch']->id,
            'delivery_date' => now()->addDays(2)->toDateString(),
            'is_urgent' => '1',
            'tax_rate' => 5,
            'advance_amount' => 300,
            'payment_mode' => 'upi',
            'transaction_ref' => 'UTR123456789',
            'rack_location' => 'R-19',
            'items' => [
                0 => [
                    'service_id' => $shirtService->id,
                    'garment_name' => 'White Shirt',
                    'service_type' => 'tailoring',
                    'quantity' => 1,
                    'unit_price' => 500,
                    'addon_price' => 50,
                    'color_brand' => 'White / Linen',
                ],
                2 => [
                    'service_id' => '',
                    'garment_name' => 'Custom Silk Saree',
                    'service_type' => 'dry_clean',
                    'quantity' => 1,
                    'unit_price' => 450,
                    'addon_price' => 0,
                    'color_brand' => 'Red / Kanjivaram',
                    'photo_type' => 'stain_before',
                    'photos' => [$photo],
                ],
            ],
        ]);

        $order = Order::withoutGlobalScopes()->where('company_id', $shop['company']->id)->firstOrFail();
        $response->assertRedirect("/orders/{$order->id}");

        $this->assertSame('R-19', $order->rack_location);
        $this->assertSame('UTR123456789', $order->payments()->firstOrFail()->transaction_ref);

        $items = $order->items()->orderBy('id')->get();
        $this->assertCount(2, $items);
        $this->assertSame('White / Linen', $items[0]->color_brand);
        $this->assertSame('dry_clean', $items[1]->service_type);
        $this->assertSame('Red / Kanjivaram', $items[1]->color_brand);
        $this->assertCount(1, $items[1]->photos);
    }

    public function test_owner_can_edit_and_update_order_items_and_totals(): void
    {
        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Edit Owner',
            'shop_name' => 'Edit Stitch Shop',
            'email' => 'edit@stitch.in',
            'phone' => '9876511111',
            'password' => 'Password123',
            'tax_mode' => 'non_gst',
            'invoice_prefix' => 'ESS',
        ]);

        $this->actingAs($shop['user']);

        $customer = Customer::query()->create([
            'company_id' => $shop['company']->id,
            'name' => 'Aman Verma',
            'phone' => '9811122233',
        ]);

        $shirtService = Service::withoutGlobalScopes()
            ->where('company_id', $shop['company']->id)
            ->where('name', 'Shirt Stitching')
            ->firstOrFail();

        $this->post('/pos', [
            'customer_id' => $customer->id,
            'delivery_date' => now()->addDays(4)->toDateString(),
            'advance_amount' => 100,
            'payment_mode' => 'cash',
            'items' => [
                [
                    'service_id' => $shirtService->id,
                    'garment_name' => 'Blue Shirt',
                    'service_type' => 'tailoring',
                    'quantity' => 1,
                    'unit_price' => 350,
                    'addon_price' => 0,
                ],
            ],
        ])->assertRedirect();

        $order = Order::withoutGlobalScopes()->where('company_id', $shop['company']->id)->firstOrFail();
        $existingItem = $order->items()->firstOrFail();

        $this->get('/orders')
            ->assertOk()
            ->assertSee(route('orders.edit', $order), false);

        $this->get(route('orders.edit', $order))
            ->assertOk()
            ->assertSee("Edit {$order->order_number}")
            ->assertSee('Save Order Changes');

        $this->put(route('orders.update', $order), [
            'customer_id' => $customer->id,
            'branch_id' => $shop['branch']->id,
            'order_date' => now()->toDateString(),
            'delivery_date' => now()->addDays(5)->toDateString(),
            'discount' => 50,
            'rack_location' => 'R-22',
            'items' => [
                [
                    'id' => $existingItem->id,
                    'service_id' => $shirtService->id,
                    'garment_name' => 'Blue Formal Shirt',
                    'service_type' => 'tailoring',
                    'quantity' => 2,
                    'unit_price' => 350,
                    'addon_price' => 25,
                ],
                [
                    'service_id' => '',
                    'garment_name' => 'Trouser Hemming',
                    'service_type' => 'alteration',
                    'quantity' => 1,
                    'unit_price' => 150,
                    'addon_price' => 0,
                ],
            ],
        ])->assertRedirect(route('orders.show', $order));

        $order->refresh();
        // Subtotal: 2*(350+25) + 1*150 = 900; -50 discount = 850 total; 100 paid => 750 due.
        $this->assertSame('900.00', $order->subtotal);
        $this->assertSame('850.00', $order->total_amount);
        $this->assertSame('100.00', $order->paid_amount);
        $this->assertSame('750.00', $order->balance_amount);
        $this->assertSame('R-22', $order->rack_location);

        $updatedItems = $order->items()->orderBy('id')->get();
        $this->assertCount(2, $updatedItems);
        $this->assertSame('Blue Formal Shirt', $updatedItems[0]->garment_name);
        $this->assertSame('ESS-1001-1/2', $updatedItems[0]->item_tag_code);
        $this->assertSame('ESS-1001-2/2', $updatedItems[1]->item_tag_code);
    }

    public function test_order_update_prevents_overpayment_and_removing_assigned_items_and_cleans_photos(): void
    {
        Storage::fake('public');

        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Guard Owner',
            'shop_name' => 'Guard Stitch',
            'email' => 'guard@stitch.in',
            'phone' => '9876599999',
            'password' => 'Password123',
            'tax_mode' => 'gst',
        ]);

        $this->actingAs($shop['user']);

        $karigar = app(\App\Modules\AuthTenant\Services\StaffManagementService::class)->addStaffMember($shop['company']->id, [
            'name' => 'Guard Karigar',
            'email' => 'karigar.guard@stitch.in',
            'phone' => '9876588888',
            'password' => 'Password123',
            'role_name' => \App\Modules\AuthTenant\Enums\UserRole::MASTER_KARIGAR->value,
            'wage_type' => 'piece_rate',
        ]);

        $photo = UploadedFile::fake()->image('old-stain.jpg', 500, 500);

        $this->post('/pos', [
            'customer_name' => 'Check Client',
            'customer_phone' => '9800001111',
            'advance_amount' => 400,
            'payment_mode' => 'cash',
            'items' => [
                [
                    'garment_name' => 'Item One',
                    'service_type' => 'tailoring',
                    'quantity' => 1,
                    'unit_price' => 500,
                ],
                [
                    'garment_name' => 'Item Two',
                    'service_type' => 'dry_clean',
                    'quantity' => 1,
                    'unit_price' => 300,
                    'photos' => [$photo],
                ],
            ],
        ])->assertRedirect();

        $order = Order::withoutGlobalScopes()->where('company_id', $shop['company']->id)->firstOrFail();
        $items = $order->items()->with('photos')->orderBy('id')->get();
        $photoPath = $items[1]->photos->firstOrFail()->file_path;
        Storage::disk('public')->assertExists($photoPath);

        // Assign first item to karigar.
        $this->post("/workshop/items/{$items[0]->id}/assign", [
            'karigar_id' => $karigar->user_id,
            'stage' => 'stitching',
        ])->assertRedirect();

        // Attempt to remove assigned item should fail validation.
        $this->put(route('orders.update', $order), [
            'customer_id' => $order->customer_id,
            'order_date' => now()->toDateString(),
            'items' => [
                [
                    'id' => $items[1]->id,
                    'garment_name' => 'Item Two',
                    'service_type' => 'dry_clean',
                    'quantity' => 1,
                    'unit_price' => 500,
                ],
            ],
        ])->assertSessionHasErrors('items');

        // Attempt to lower total below already-paid amount (400) should fail validation.
        $this->put(route('orders.update', $order), [
            'customer_id' => $order->customer_id,
            'order_date' => now()->toDateString(),
            'items' => [
                [
                    'id' => $items[0]->id,
                    'garment_name' => 'Item One',
                    'service_type' => 'tailoring',
                    'quantity' => 1,
                    'unit_price' => 200,
                ],
            ],
        ])->assertSessionHasErrors('items');

        // Removing unassigned Item Two should delete its stored photo and preserve default 5% GST when omitted.
        $this->put(route('orders.update', $order), [
            'customer_id' => $order->customer_id,
            'order_date' => now()->toDateString(),
            'items' => [
                [
                    'id' => $items[0]->id,
                    'garment_name' => 'Item One',
                    'service_type' => 'tailoring',
                    'quantity' => 1,
                    'unit_price' => 500,
                ],
            ],
        ])->assertRedirect(route('orders.show', $order));

        Storage::disk('public')->assertMissing($photoPath);
        $order->refresh();
        $this->assertSame('25.00', $order->tax_amount);
        $this->assertSame('525.00', $order->total_amount);
    }
}
