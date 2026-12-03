<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\AuthTenant\Enums\UserRole;
use App\Modules\AuthTenant\Services\ShopOnboardingService;
use App\Modules\AuthTenant\Services\StaffManagementService;
use App\Modules\Catalog\Models\Service;
use App\Modules\Customers\Models\Customer;
use App\Modules\Measurements\Models\CustomerMeasurement;
use App\Modules\Measurements\Models\MeasurementTemplate;
use App\Modules\OrdersPOS\Enums\OrderStatus;
use App\Modules\OrdersPOS\Services\OrderBookingService;
use App\Modules\OrdersPOS\Services\OrderStatusAndPaymentService;
use App\Modules\Subscriptions\Models\Plan;
use App\Modules\Subscriptions\Services\SubscriptionService;
use App\Modules\WorkshopKarigar\Services\WorkshopService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(StitchCleanSeeder::class);

        User::query()->firstOrCreate(
            ['email' => 'admin@stitchclean.com'],
            [
                'name' => 'Platform Super Admin',
                'phone' => '9000000000',
                'password' => 'Password123',
                'role_type' => UserRole::SUPER_ADMIN->value,
                'status' => 'active',
            ]
        );

        if (User::query()->where('email', 'owner@stitchclean.com')->exists()) {
            return;
        }

        $onboarding = app(ShopOnboardingService::class);
        $staffService = app(StaffManagementService::class);
        $tenantContext = app(TenantContext::class);

        $shop = $onboarding->registerShop([
            'owner_name' => 'Deepak Sharma',
            'shop_name' => 'Royal Stitch & Dry Clean',
            'email' => 'owner@stitchclean.com',
            'phone' => '9876543210',
            'password' => 'Password123',
            'address' => 'Main Market, Sector 14, Sirsa, Haryana',
            'branch_name' => 'Main Counter',
            'tax_mode' => 'gst',
            'gstin' => '06AABCS1429B1Z5',
            'currency' => 'INR',
            'invoice_prefix' => 'RSC',
        ]);

        $growthPlan = Plan::query()->where('slug', 'growth-monthly')->first();
        if ($growthPlan !== null) {
            app(SubscriptionService::class)->activatePlan($shop['company'], $growthPlan, 'manual', 'DEMO-PLAN-001', 'INR');
        }

        $staffService->addStaffMember($shop['company']->id, [
            'name' => 'Priya Counter',
            'email' => 'counter@stitchclean.com',
            'phone' => '9876543211',
            'password' => 'Password123',
            'role_name' => UserRole::COUNTER_STAFF->value,
            'branch_id' => $shop['branch']->id,
            'wage_type' => 'monthly',
            'monthly_salary' => 15000,
        ]);

        $karigarMembership = $staffService->addStaffMember($shop['company']->id, [
            'name' => 'Master Salim',
            'email' => 'karigar@stitchclean.com',
            'phone' => '9876543212',
            'password' => 'Password123',
            'role_name' => UserRole::MASTER_KARIGAR->value,
            'branch_id' => $shop['branch']->id,
            'wage_type' => 'piece_rate',
        ]);

        $tenantContext->setCompanyId($shop['company']->id);
        $tenantContext->setBranchId($shop['branch']->id);

        $customer1 = Customer::query()->create([
            'name' => 'Rajesh Verma',
            'phone' => '9812300101',
            'address' => 'Model Town, Sirsa',
            'notes' => 'Prefers slim-fit shirts and evening delivery.',
        ]);

        $customer2 = Customer::query()->create([
            'name' => 'Sunita Devi',
            'phone' => '9812300102',
            'address' => 'HUDA Sector 20',
            'notes' => 'Delicate silk dry-clean instructions.',
        ]);

        $shirtTemplate = MeasurementTemplate::query()->where('garment_name', 'Shirt')->first();
        $measurement1 = CustomerMeasurement::query()->create([
            'customer_id' => $customer1->id,
            'template_id' => $shirtTemplate?->id,
            'profile_label' => 'Self (Formal)',
            'measurements_json' => [
                'Length' => '28.5',
                'Chest' => '40',
                'Waist' => '36',
                'Shoulder' => '17.5',
                'Sleeve' => '24.5',
                'Neck' => '15.5',
            ],
            'unit' => 'in',
        ]);

        $shirtService = Service::query()->where('name', 'Shirt Stitching')->first();
        $coatCleanService = Service::query()->where('name', 'Coat / Blazer Dry Clean')->first();

        $bookingService = app(OrderBookingService::class);
        $statusService = app(OrderStatusAndPaymentService::class);
        $workshopService = app(WorkshopService::class);

        $order1 = $bookingService->book([
            'customer_id' => $customer1->id,
            'branch_id' => $shop['branch']->id,
            'delivery_date' => now()->addDays(2)->toDateString(),
            'tax_rate' => 5,
            'advance_amount' => 300,
            'payment_mode' => 'upi',
            'items' => [
                [
                    'service_id' => $shirtService?->id,
                    'customer_measurement_id' => $measurement1->id,
                    'garment_name' => 'Formal Cotton Shirt',
                    'service_type' => 'tailoring',
                    'quantity' => 2,
                    'unit_price' => 350,
                    'addon_price' => 0,
                    'instructions' => 'Cutaway collar, double cuff',
                ],
            ],
        ], $shop['user']->id);

        $workshopService->assignItem($order1->items->first(), $karigarMembership->user_id, 'stitching', null, $shop['user']->id);

        $order2 = $bookingService->book([
            'customer_id' => $customer2->id,
            'branch_id' => $shop['branch']->id,
            'delivery_date' => now()->toDateString(),
            'is_urgent' => true,
            'tax_rate' => 5,
            'advance_amount' => 200,
            'payment_mode' => 'cash',
            'items' => [
                [
                    'service_id' => $coatCleanService?->id,
                    'garment_name' => 'Winter Wool Coat',
                    'service_type' => 'dry_clean',
                    'quantity' => 1,
                    'unit_price' => 350,
                    'addon_price' => 50,
                    'color_brand' => 'Navy / Raymond',
                    'stain_notes' => 'Light coffee mark near pocket',
                ],
            ],
        ], $shop['user']->id);

        $statusService->updateStatus($order2, OrderStatus::READY_FOR_DELIVERY, 'R-04', 'Pressed and bagged', $shop['user']->id);
    }
}
