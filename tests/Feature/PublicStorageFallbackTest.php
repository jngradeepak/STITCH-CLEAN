<?php

namespace Tests\Feature;

use App\Modules\AuthTenant\Services\ShopOnboardingService;
use App\Modules\OrdersPOS\Services\OrderBookingService;
use Database\Seeders\StitchCleanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicStorageFallbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_storage_route_serves_uploaded_logo_files(): void
    {
        Storage::fake('public');

        $logo = UploadedFile::fake()->image('brand-logo.png', 120, 40);
        Storage::disk('public')->putFileAs('platform/branding', $logo, 'brand-logo.png');
        Storage::disk('public')->putFileAs('tenants/1/logos', $logo, 'shop-logo.png');

        $this->get('/storage/platform/branding/brand-logo.png')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->get('/storage/tenants/1/logos/shop-logo.png')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_public_storage_route_blocks_traversal_hidden_and_missing_files(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('.gitignore', "*\n");

        $this->get('/storage/.gitignore')->assertNotFound();
        $this->get('/storage/../.env')->assertNotFound();
        $this->get('/storage/tenants/../../.env')->assertNotFound();
        $this->get('/storage/non-existent/logo.png')->assertNotFound();
    }

    public function test_invoice_pdf_renders_with_uploaded_shop_logo_on_public_disk(): void
    {
        Storage::fake('public');
        $this->seed(StitchCleanSeeder::class);

        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Logo PDF Owner',
            'shop_name' => 'Logo PDF Tailors',
            'email' => 'logopdf@tailors.in',
            'phone' => '9812345670',
            'password' => 'Password123',
            'invoice_prefix' => 'LP',
        ]);

        $this->actingAs($shop['user']);

        $this->put('/settings/shop', [
            'name' => 'Logo PDF Tailors',
            'phone' => '9812345670',
            'tax_mode' => 'non_gst',
            'currency' => 'INR',
            'timezone' => 'Asia/Kolkata',
            'invoice_prefix' => 'LP',
            'logo' => UploadedFile::fake()->image('shop-logo.png', 200, 200),
        ])->assertRedirect('/settings/shop');

        $shop['company']->refresh();
        $this->assertNotNull($shop['company']->logo_path);
        Storage::disk('public')->assertExists($shop['company']->logo_path);

        $order = app(OrderBookingService::class)->book([
            'customer_name' => 'Test Customer',
            'customer_phone' => '9811122233',
            'items' => [
                [
                    'garment_name' => 'Kurta',
                    'service_type' => 'tailoring',
                    'quantity' => 1,
                    'unit_price' => 500,
                ],
            ],
        ], $shop['user']->id);

        $pdfResponse = $this->get("/orders/{$order->id}/receipt/pdf?format=a4");
        $pdfResponse->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());
    }
}
