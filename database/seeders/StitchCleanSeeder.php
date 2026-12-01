<?php

namespace Database\Seeders;

use App\Modules\Subscriptions\Models\Plan;
use Illuminate\Database\Seeder;

class StitchCleanSeeder extends Seeder
{
    /**
     * Core SaaS subscription plans aligned with PRD Section 11.
     */
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Starter Plan',
                'slug' => 'starter-monthly',
                'price_inr' => 499.00,
                'price_usd' => 9.00,
                'billing_cycle' => 'monthly',
                'max_branches' => 1,
                'max_monthly_orders' => 500,
                'whatsapp_api_enabled' => false,
                'is_active' => true,
            ],
            [
                'name' => 'Growth Plan',
                'slug' => 'growth-monthly',
                'price_inr' => 999.00,
                'price_usd' => 19.00,
                'billing_cycle' => 'monthly',
                'max_branches' => 1,
                'max_monthly_orders' => null,
                'whatsapp_api_enabled' => false,
                'is_active' => true,
            ],
            [
                'name' => 'Multi-Branch Pro',
                'slug' => 'multi-branch-pro-monthly',
                'price_inr' => 1999.00,
                'price_usd' => 39.00,
                'billing_cycle' => 'monthly',
                'max_branches' => 3,
                'max_monthly_orders' => null,
                'whatsapp_api_enabled' => true,
                'is_active' => true,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::query()->updateOrCreate(['slug' => $plan['slug']], $plan);
        }
    }
}
