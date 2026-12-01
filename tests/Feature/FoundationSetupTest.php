<?php

namespace Tests\Feature;

use App\Modules\AuthTenant\Models\Company;
use App\Modules\Customers\Models\Customer;
use App\Modules\Subscriptions\Models\Plan;
use App\Support\Tenancy\TenantContext;
use Database\Seeders\StitchCleanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_welcome_and_api_health_endpoints_return_ok(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Stitch & Clean');

        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('app', 'Stitch & Clean');
    }

    public function test_tenant_scope_strictly_isolates_company_data(): void
    {
        $shopA = Company::query()->create([
            'name' => 'Sirsa Royal Tailors',
            'slug' => 'sirsa-royal-tailors',
            'currency' => 'INR',
        ]);

        $shopB = Company::query()->create([
            'name' => 'Haryana Dry Cleaners',
            'slug' => 'haryana-dry-cleaners',
            'currency' => 'INR',
        ]);

        $tenant = app(TenantContext::class);

        $tenant->setCompanyId($shopA->id);
        $customerA = Customer::query()->create([
            'name' => 'Amit Kumar',
            'phone' => '9876543210',
        ]);

        $tenant->setCompanyId($shopB->id);
        $customerB = Customer::query()->create([
            'name' => 'Priya Sharma',
            'phone' => '9876500001',
        ]);

        $tenant->setCompanyId($shopA->id);
        $this->assertSame([$customerA->id], Customer::query()->pluck('id')->all());

        $tenant->setCompanyId($shopB->id);
        $this->assertSame([$customerB->id], Customer::query()->pluck('id')->all());
    }

    public function test_stitch_clean_seeder_creates_default_saas_plans(): void
    {
        $this->seed(StitchCleanSeeder::class);

        $this->assertDatabaseCount('plans', 3);
        $this->assertTrue(Plan::query()->where('slug', 'starter-monthly')->exists());
        $this->assertTrue(Plan::query()->where('slug', 'growth-monthly')->exists());
        $this->assertTrue(Plan::query()->where('slug', 'multi-branch-pro-monthly')->exists());
    }
}
