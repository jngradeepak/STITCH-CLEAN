<?php

namespace App\Modules\Subscriptions\Services;

use App\Modules\AuthTenant\Models\Company;
use App\Modules\OrdersPOS\Models\Order;
use App\Modules\Subscriptions\Models\Plan;
use App\Modules\Subscriptions\Models\SaasPayment;
use App\Modules\Subscriptions\Models\Subscription;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Handles SaaS plan quotas, self-hosted licensing, and Razorpay/Stripe activations.
 */
class SubscriptionService
{
    public function isSelfHosted(): bool
    {
        return config('stitch_clean.deployment_mode') === 'self_hosted';
    }

    public function monthlyOrderCount(Company $company): int
    {
        return Order::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->count();
    }

    public function assertCanCreateOrder(Company $company): void
    {
        if ($this->isSelfHosted()) {
            return;
        }

        $subscription = $company->activeSubscription()->with('plan')->first();

        if ($subscription === null) {
            return;
        }

        if ($subscription->ends_at !== null && $subscription->ends_at->isPast()) {
            throw ValidationException::withMessages([
                'subscription' => ['Your subscription or trial has expired. Please upgrade your plan under Billing.'],
            ]);
        }

        $maxMonthlyOrders = $subscription->plan?->max_monthly_orders;

        if ($maxMonthlyOrders !== null && $this->monthlyOrderCount($company) >= $maxMonthlyOrders) {
            throw ValidationException::withMessages([
                'subscription' => ["Monthly order limit ({$maxMonthlyOrders}) reached for your current plan. Upgrade to Growth for unlimited orders."],
            ]);
        }
    }

    public function activatePlan(
        Company $company,
        Plan $plan,
        string $gateway = 'razorpay',
        ?string $transactionId = null,
        string $currency = 'INR'
    ): Subscription {
        return DB::transaction(function () use ($company, $plan, $gateway, $transactionId, $currency): Subscription {
            Subscription::query()
                ->where('company_id', $company->id)
                ->whereIn('status', ['trial', 'active'])
                ->update(['status' => 'superseded']);

            $days = $plan->billing_cycle === 'annual' ? 365 : 30;

            $subscription = Subscription::query()->create([
                'company_id' => $company->id,
                'plan_id' => $plan->id,
                'status' => 'active',
                'starts_at' => now(),
                'ends_at' => now()->addDays($days),
            ]);

            $amount = strtoupper($currency) === 'USD' ? (float) $plan->price_usd : (float) $plan->price_inr;

            SaasPayment::query()->create([
                'company_id' => $company->id,
                'subscription_id' => $subscription->id,
                'gateway' => $gateway,
                'transaction_id' => $transactionId ?: strtoupper($gateway).'-'.uniqid(),
                'amount' => $amount,
                'currency' => strtoupper($currency),
                'status' => 'captured',
            ]);

            return $subscription->load('plan');
        });
    }

    public function verifyRazorpaySignature(string $rawBody, ?string $signature): bool
    {
        $secret = config('stitch_clean.gateways.razorpay.webhook_secret');

        if (empty($secret)) {
            return true;
        }

        if (empty($signature)) {
            return false;
        }

        $expected = hash_hmac('sha256', $rawBody, (string) $secret);

        return hash_equals($expected, $signature);
    }

    public function verifyStripeSignature(string $rawBody, ?string $signatureHeader): bool
    {
        $secret = config('stitch_clean.gateways.stripe.webhook_secret');

        if (empty($secret)) {
            return true;
        }

        if (empty($signatureHeader)) {
            return false;
        }

        // Standard Stripe v1 signature header check: t=...,v1=...
        $parts = [];
        foreach (explode(',', $signatureHeader) as $segment) {
            [$k, $v] = array_pad(explode('=', trim($segment), 2), 2, null);
            if ($k !== null && $v !== null) {
                $parts[$k] = $v;
            }
        }

        if (empty($parts['t']) || empty($parts['v1'])) {
            return false;
        }

        $expected = hash_hmac('sha256', $parts['t'].'.'.$rawBody, (string) $secret);

        return hash_equals($expected, $parts['v1']);
    }
}
