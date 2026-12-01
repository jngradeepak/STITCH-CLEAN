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
}
