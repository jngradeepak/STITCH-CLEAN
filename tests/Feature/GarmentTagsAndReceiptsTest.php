<?php

namespace Tests\Feature;

use App\Modules\AuthTenant\Services\ShopOnboardingService;
use App\Modules\OrdersPOS\Services\OrderBookingService;
use Database\Seeders\StitchCleanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GarmentTagsAndReceiptsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StitchCleanSeeder::class);
    }

    public function test_printable_tags_thermal_receipts_and_pdfs_render_cleanly(): void
    {
        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Deepak',
            'shop_name' => 'Sirsa Tailors',
            'email' => 'deepak@sirsatailors.in',
            'phone' => '9876543210',
            'password' => 'Password123',
            'invoice_prefix' => 'ST',
        ]);

        $this->actingAs($shop['user']);

        $order = app(OrderBookingService::class)->book([
            'customer_name' => 'Mohan Lal',
            'customer_phone' => '9812300001',
            'advance_amount' => 150,
            'payment_mode' => 'cash',
            'items' => [
                [
                    'garment_name' => 'Winter Coat',
                    'service_type' => 'dry_clean',
                    'quantity' => 1,
                    'unit_price' => 300,
                    'stain_notes' => 'Coffee drop on cuff',
                ],
                [
                    'garment_name' => 'Cotton Shirt',
                    'service_type' => 'tailoring',
                    'quantity' => 1,
                    'unit_price' => 350,
                ],
            ],
        ], $shop['user']->id);

        // Printable garment tags (with SVG barcode + QR)
        $this->get("/orders/{$order->id}/tags")
            ->assertOk()
            ->assertSee('ST-1001-1/2')
            ->assertSee('ST-1001-2/2')
            ->assertSee('<svg', false);

        // Thermal receipt HTML (58mm & 80mm)
        $this->get("/orders/{$order->id}/receipt/thermal?width=58mm")
            ->assertOk()
            ->assertSee('Sirsa Tailors')
            ->assertSee('ST-1001');

        $this->get("/orders/{$order->id}/receipt/thermal?width=80mm")
            ->assertOk()
            ->assertSee('650.00')
            ->assertSee('500.00');

        // DomPDF generation for A4 and 80mm thermal PDF
        $pdfResponse = $this->get("/orders/{$order->id}/receipt/pdf?format=a4");
        $pdfResponse->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        $thermalPdfResponse = $this->get("/orders/{$order->id}/receipt/pdf?format=80mm");
        $thermalPdfResponse->assertOk();
        $this->assertStringStartsWith('%PDF-', $thermalPdfResponse->getContent());
    }

    public function test_tag_scan_lookup_works_on_web_and_api_and_respects_tenancy(): void
    {
        $onboarding = app(ShopOnboardingService::class);

        $shopA = $onboarding->registerShop([
            'owner_name' => 'Owner A',
            'shop_name' => 'Shop A',
            'email' => 'a@shop.in',
            'phone' => '9800011111',
            'password' => 'Password123',
        ]);

        $this->actingAs($shopA['user']);
        $order = app(OrderBookingService::class)->book([
            'customer_name' => 'Kiran',
            'customer_phone' => '9800099999',
            'items' => [
                [
                    'garment_name' => 'Saree',
                    'service_type' => 'dry_clean',
                    'quantity' => 1,
                    'unit_price' => 220,
                ],
            ],
        ], $shopA['user']->id);

        $this->get('/tags/scan?code=ORD-1001-1/1')
            ->assertRedirect("/orders/{$order->id}");

        Sanctum::actingAs($shopA['user']);
        $this->getJson('/api/v1/tags/lookup?code=ORD-1001-1/1')
            ->assertOk()
            ->assertJsonPath('matched_by', 'item_tag_code')
            ->assertJsonPath('order.order_number', 'ORD-1001');

        $shopB = $onboarding->registerShop([
            'owner_name' => 'Owner B',
            'shop_name' => 'Shop B',
            'email' => 'b@shop.in',
            'phone' => '9800022222',
            'password' => 'Password123',
        ]);

        Sanctum::actingAs($shopB['user']);
        $this->getJson('/api/v1/tags/lookup?code=ORD-1001-1/1')
            ->assertNotFound();
    }
}
