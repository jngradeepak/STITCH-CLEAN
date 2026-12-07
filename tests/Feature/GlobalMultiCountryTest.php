<?php

namespace Tests\Feature;

use App\Modules\AuthTenant\Models\Company;
use App\Modules\AuthTenant\Services\ShopOnboardingService;
use App\Modules\OrdersPOS\Services\OrderBookingService;
use App\Modules\WhatsAppNotifications\Enums\NotificationEvent;
use App\Modules\WhatsAppNotifications\Services\WhatsAppMessageBuilder;
use Database\Seeders\StitchCleanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlobalMultiCountryTest extends TestCase
{
    use RefreshDatabase;

    public function test_shop_can_register_and_operate_in_any_country_with_custom_tax_currency_and_whatsapp_code(): void
    {
        $this->seed(StitchCleanSeeder::class);

        // Register a UAE shop via web registration form using country_code preset.
        $this->post('/register', [
            'owner_name' => 'Tariq Al Mansoor',
            'shop_name' => 'Dubai Bespoke Tailors',
            'email' => 'tariq@dubaibespoke.ae',
            'phone' => '0501234567',
            'country_code' => 'AE',
            'currency' => 'AED',
            'tax_mode' => 'gst',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertRedirect('/dashboard');

        $company = Company::query()->where('name', 'Dubai Bespoke Tailors')->firstOrFail();
        $this->assertSame('AE', $company->country_code);
        $this->assertSame('AED', $company->currency);
        $this->assertSame('Asia/Dubai', $company->timezone);
        $this->assertSame('971', $company->phone_country_code);
        $this->assertSame('VAT', $company->taxLabel());
        $this->assertSame('TRN', $company->taxIdLabel());
        $this->assertSame(5.0, $company->defaultTaxRate());

        // Update shop settings to UK (GBP, 20% VAT, VAT Reg, +44).
        $this->put('/settings/shop', [
            'name' => 'Savile Row Studio',
            'country_code' => 'GB',
            'phone_country_code' => '44',
            'phone' => '02079460000',
            'address' => 'London, UK',
            'tax_mode' => 'gst',
            'tax_label' => 'VAT',
            'tax_id_label' => 'VAT Reg',
            'gstin' => 'GB123456789',
            'default_tax_rate' => 20,
            'currency' => 'GBP',
            'timezone' => 'Europe/London',
            'invoice_prefix' => 'UK',
        ])->assertRedirect('/settings/shop');

        $company->refresh();
        $this->assertSame('GBP', $company->currency);
        $this->assertSame('Europe/London', $company->timezone);
        $this->assertSame('44', $company->phone_country_code);
        $this->assertSame(20.0, $company->defaultTaxRate());

        // POS page displays VAT % instead of GST %.
        $this->get('/pos')
            ->assertOk()
            ->assertSee('VAT %')
            ->assertSee('GBP');

        // Booking an order applies the shop's 20% default VAT rate when tax_rate is omitted.
        $order = app(OrderBookingService::class)->book([
            'customer_name' => 'Oliver Twist',
            'customer_phone' => '07700900123',
            'advance_amount' => 60,
            'payment_mode' => 'card',
            'items' => [
                ['garment_name' => 'Wool Overcoat', 'service_type' => 'tailoring', 'quantity' => 1, 'unit_price' => 100],
            ],
        ], auth()->id());

        $this->assertSame('100.00', $order->subtotal);
        $this->assertSame('20.00', $order->tax_amount);
        $this->assertSame('120.00', $order->total_amount);

        // Thermal receipt shows VAT Reg and Tax (VAT) instead of India-specific GSTIN.
        $this->get("/orders/{$order->id}/receipt/thermal")
            ->assertOk()
            ->assertSee('VAT Reg: GB123456789')
            ->assertSee('Tax (VAT)')
            ->assertDontSee('GSTIN');

        // PDF invoice generates cleanly with VAT labels.
        $pdfResponse = $this->get("/orders/{$order->id}/receipt/pdf?format=a4");
        $pdfResponse->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        // WhatsApp URL uses UK country code (+44) for local UK number.
        $waUrl = app(WhatsAppMessageBuilder::class)->buildClickToSendUrl($order, $company, NotificationEvent::ORDER_BOOKED);
        $this->assertNotNull($waUrl);
        $this->assertStringStartsWith('https://wa.me/447700900123?text=', $waUrl);
    }

    public function test_whatsapp_phone_normalization_handles_multiple_countries_and_explicit_intl_numbers(): void
    {
        $this->seed(StitchCleanSeeder::class);

        $usShop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'US Owner',
            'shop_name' => 'NYC Cleaners',
            'email' => 'owner@nyccleaners.com',
            'phone' => '4155550100',
            'country_code' => 'US',
            'password' => 'Password123',
        ]);

        $this->assertSame('14155551234', $usShop['company']->normalizeWhatsAppPhone('(415) 555-1234'));
        $this->assertSame('971501234567', $usShop['company']->normalizeWhatsAppPhone('+971 50 123 4567'));

        $inShop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'IN Owner',
            'shop_name' => 'Delhi Tailors',
            'email' => 'owner@delhitailors.in',
            'phone' => '9812345678',
            'country_code' => 'IN',
            'password' => 'Password123',
        ]);

        $this->assertSame('919123456789', $inShop['company']->normalizeWhatsAppPhone('9123456789'));
        $this->assertSame('919812345678', $inShop['company']->normalizeWhatsAppPhone('09812345678'));
    }
}
