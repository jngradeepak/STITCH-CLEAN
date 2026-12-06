<?php

namespace Tests\Feature;

use App\Modules\AuthTenant\Services\ShopOnboardingService;
use App\Modules\Customers\Models\Customer;
use App\Modules\Measurements\Models\CustomerMeasurement;
use App\Modules\Measurements\Models\MeasurementTemplate;
use App\Modules\OrdersPOS\Services\OrderBookingService;
use Database\Seeders\StitchCleanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CustomersMeasurementsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StitchCleanSeeder::class);
    }

    public function test_onboarding_seeds_default_templates_and_customer_isolation_works(): void
    {
        $onboarding = app(ShopOnboardingService::class);

        $shopA = $onboarding->registerShop([
            'owner_name' => 'Owner A',
            'shop_name' => 'Shop A Tailors',
            'email' => 'ownera@shop.in',
            'phone' => '9876500001',
            'password' => 'Password123',
        ]);

        $shopB = $onboarding->registerShop([
            'owner_name' => 'Owner B',
            'shop_name' => 'Shop B Boutique',
            'email' => 'ownerb@shop.in',
            'phone' => '9876500002',
            'password' => 'Password123',
        ]);

        $this->actingAs($shopA['user']);
        $this->get('/measurements/templates')
            ->assertOk()
            ->assertSee('Shirt')
            ->assertSee('Ladies Suit / Kurti');

        // Same phone number allowed across different tenants.
        $this->post('/customers', [
            'name' => 'Rajesh Kumar',
            'phone' => '9812312345',
            'address' => 'Sirsa',
        ])->assertRedirect();

        $customerA = Customer::withoutGlobalScopes()
            ->where('company_id', $shopA['company']->id)
            ->firstOrFail();

        $this->actingAs($shopB['user']);
        $this->post('/customers', [
            'name' => 'Rajesh B',
            'phone' => '9812312345',
        ])->assertRedirect();

        // Shop B cannot access Shop A's customer profile.
        $this->get("/customers/{$customerA->id}")->assertNotFound();

        $this->actingAs($shopA['user']);
        $this->get('/customers?q=9812312345')
            ->assertOk()
            ->assertSee('Rajesh Kumar')
            ->assertSee('data-edit-customer', false)
            ->assertDontSee('Rajesh B');

        $this->put("/customers/{$customerA->id}", [
            '_modal' => 'edit-customer',
            'name' => 'Rajesh Kumar Updated',
            'phone' => '9812312345',
            'address' => 'Hisar',
        ])->assertRedirect('/customers');

        $this->assertSame('Rajesh Kumar Updated', $customerA->fresh()->name);
        $this->assertSame('Hisar', $customerA->fresh()->address);

        // Pagination slices customers according to per_page and page.
        for ($i = 1; $i <= 12; $i++) {
            Customer::query()->create([
                'company_id' => $shopA['company']->id,
                'name' => "Customer {$i}",
                'phone' => '98000000' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            ]);
        }

        $this->get('/customers?per_page=10&page=1')
            ->assertOk()
            ->assertSee('Showing')
            ->assertSee('of')
            ->assertSee('Customer 12')
            ->assertDontSee('Rajesh Kumar Updated');

        $this->get('/customers?per_page=10&page=2')
            ->assertOk()
            ->assertSee('Rajesh Kumar Updated');
    }

    public function test_customer_can_store_multiple_measurement_profiles_with_reference_photo(): void
    {
        Storage::fake('public');

        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Boutique Owner',
            'shop_name' => 'Design Studio',
            'email' => 'studio@design.in',
            'phone' => '9876540000',
            'password' => 'Password123',
        ]);

        $this->actingAs($shop['user']);

        $customer = Customer::query()->create([
            'company_id' => $shop['company']->id,
            'name' => 'Sunita Devi',
            'phone' => '9811199999',
        ]);

        $template = MeasurementTemplate::withoutGlobalScopes()
            ->where('company_id', $shop['company']->id)
            ->where('garment_name', 'Blouse')
            ->firstOrFail();

        $photo = UploadedFile::fake()->image('neck-pattern.png', 1600, 1200);

        $this->post("/customers/{$customer->id}/measurements", [
            'template_id' => $template->id,
            'profile_label' => 'Self - Festive',
            'unit' => 'in',
            'measurements' => [
                'Length' => '14.5',
                'Chest' => '36',
                'Waist' => '30',
            ],
            'notes' => 'Deep back boat neck',
            'photos' => [$photo],
        ])->assertRedirect("/customers/{$customer->id}");

        $measurement = CustomerMeasurement::withoutGlobalScopes()
            ->where('customer_id', $customer->id)
            ->firstOrFail();

        $this->assertSame('Self - Festive', $measurement->profile_label);
        $this->assertSame('36', $measurement->measurements_json['Chest']);
        $this->assertCount(1, $measurement->reference_photos_json);
        Storage::disk('public')->assertExists($measurement->reference_photos_json[0]);

        $snapshot = $measurement->toOrderSnapshot();
        $this->assertSame('Blouse', $snapshot['garment_name']);
        $this->assertSame('36', $snapshot['values']['Chest']);
    }

    public function test_customers_and_measurements_api_endpoints_work(): void
    {
        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'API Tailor',
            'shop_name' => 'Fast Stitch',
            'email' => 'fast@stitch.in',
            'phone' => '9777711111',
            'password' => 'Password123',
        ]);

        Sanctum::actingAs($shop['user']);

        $customerRes = $this->postJson('/api/v1/customers', [
            'name' => 'Vikram Singh',
            'phone' => '9666655555',
        ])->assertCreated();

        $customerId = $customerRes->json('customer.id');

        $this->getJson('/api/v1/customers?q=9666655555')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Vikram Singh');

        $this->postJson('/api/v1/measurement-templates', [
            'garment_name' => 'Sherwani',
            'category' => 'ethnic',
            'unit' => 'in',
            'fields' => 'Length, Chest, Waist, Shoulder',
        ])->assertCreated();

        $this->postJson("/api/v1/customers/{$customerId}/measurements", [
            'profile_label' => 'Groom',
            'unit' => 'in',
            'measurements' => [
                'Length' => '41',
                'Chest' => '40',
            ],
        ])->assertCreated()
            ->assertJsonPath('measurement.profile_label', 'Groom');
    }

    public function test_customer_directory_and_search_show_live_orders_count(): void
    {
        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Count Check Owner',
            'shop_name' => 'Count Check Boutique',
            'email' => 'count@check.in',
            'phone' => '9888811111',
            'password' => 'Password123',
        ]);

        $this->actingAs($shop['user']);

        $customer = Customer::query()->create([
            'company_id' => $shop['company']->id,
            'name' => 'Live Count Customer',
            'phone' => '9812345670',
            'total_orders' => 5,
        ]);

        app(OrderBookingService::class)->book([
            'customer_id' => $customer->id,
            'items' => [
                [
                    'garment_name' => 'Kurti',
                    'service_type' => 'tailoring',
                    'quantity' => 1,
                    'unit_price' => 500,
                ],
            ],
        ], $shop['user']->id);

        // Simulate stale cached column after an out-of-band order deletion.
        $customer->update(['total_orders' => 5]);

        $this->get('/customers?q=9812345670')
            ->assertOk()
            ->assertSee('Live Count Customer')
            ->assertSee('<td class="px-4 py-3 text-slate-600">1</td>', false)
            ->assertDontSee('<td class="px-4 py-3 text-slate-600">5</td>', false);

        $this->getJson('/customers/search?q=9812345670')
            ->assertOk()
            ->assertJsonPath('customers.0.total_orders', 1);
    }
}
