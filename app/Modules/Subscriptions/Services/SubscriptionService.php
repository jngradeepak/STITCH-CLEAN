<?php

namespace App\Modules\Subscriptions\Services;

use App\Modules\AuthTenant\Models\Company;
use App\Modules\AuthTenant\Services\PlatformSettingsService;
use App\Modules\OrdersPOS\Models\Order;
use App\Modules\Subscriptions\Models\Plan;
use App\Modules\Subscriptions\Models\SaasPayment;
use App\Modules\Subscriptions\Models\Subscription;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

/**
 * Handles SaaS plan quotas, self-hosted licensing, and Razorpay/Stripe checkouts & webhooks.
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

    /**
     * @return array{order_id: string, amount: int, currency: string, key: string}
     */
    public function createRazorpayOrder(Company $company, Plan $plan): array
    {
        $key = (string) config('stitch_clean.gateways.razorpay.key');
        $secret = (string) config('stitch_clean.gateways.razorpay.secret');

        if ($key === '' || $secret === '') {
            throw ValidationException::withMessages([
                'gateway' => ['Razorpay API credentials are not configured. Set RAZORPAY_KEY and RAZORPAY_SECRET in .env.'],
            ]);
        }

        $inrAmount = $plan->razorpayInrAmount();
        if ($inrAmount <= 0) {
            throw ValidationException::withMessages([
                'gateway' => ['Razorpay INR price is not configured for this plan.'],
            ]);
        }

        $amountInPaise = max(100, (int) round($inrAmount * 100));

        $response = Http::withBasicAuth($key, $secret)
            ->timeout(12)
            ->post('https://api.razorpay.com/v1/orders', [
                'amount' => $amountInPaise,
                'currency' => 'INR',
                'receipt' => sprintf('sc_%d_%d_%d', $company->id, $plan->id, time()),
                'notes' => [
                    'company_id' => (string) $company->id,
                    'plan_slug' => $plan->slug,
                ],
            ]);

        if (! $response->successful() || empty($response->json('id'))) {
            throw ValidationException::withMessages([
                'gateway' => ['Unable to initiate Razorpay checkout order. Please verify your gateway keys.'],
            ]);
        }

        return [
            'order_id' => (string) $response->json('id'),
            'amount' => $amountInPaise,
            'currency' => 'INR',
            'key' => $key,
        ];
    }

    public function verifyRazorpayCheckoutSignature(string $orderId, string $paymentId, string $signature): bool
    {
        $secret = (string) config('stitch_clean.gateways.razorpay.secret');

        if ($secret === '' || $orderId === '' || $paymentId === '' || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', "{$orderId}|{$paymentId}", $secret);

        return hash_equals($expected, $signature);
    }

    /**
     * @return array{id: string, url: string}
     */
    public function createStripeCheckoutSession(
        Company $company,
        Plan $plan,
        string $successUrl,
        string $cancelUrl
    ): array {
        $secret = (string) config('stitch_clean.gateways.stripe.secret');

        if ($secret === '') {
            throw ValidationException::withMessages([
                'gateway' => ['Stripe API secret is not configured. Set STRIPE_SECRET in .env.'],
            ]);
        }

        $settingsService = app(PlatformSettingsService::class);
        $currency = $settingsService->saasCurrency();
        $planPrice = $plan->priceForCurrency($currency);
        if ($planPrice <= 0) {
            throw ValidationException::withMessages([
                'gateway' => ['Stripe checkout requires a plan price greater than zero.'],
            ]);
        }

        $isZeroDecimal = $settingsService->isZeroDecimalCurrency($currency);
        $unitAmount = $isZeroDecimal
            ? max(1, (int) round($planPrice))
            : max(100, (int) round($planPrice * 100));

        $response = Http::withToken($secret)
            ->asForm()
            ->timeout(12)
            ->post('https://api.stripe.com/v1/checkout/sessions', [
                'mode' => 'payment',
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
                'line_items[0][price_data][currency]' => strtolower($currency),
                'line_items[0][price_data][unit_amount]' => $unitAmount,
                'line_items[0][price_data][product_data][name]' => "Stitch & Clean — {$plan->name}",
                'line_items[0][quantity]' => 1,
                'metadata[company_id]' => (string) $company->id,
                'metadata[plan_slug]' => $plan->slug,
                'metadata[saas_currency]' => $currency,
            ]);

        if (! $response->successful() || empty($response->json('url'))) {
            throw ValidationException::withMessages([
                'gateway' => ['Unable to initiate Stripe checkout session. Please verify your Stripe secret key.'],
            ]);
        }

        return [
            'id' => (string) $response->json('id'),
            'url' => (string) $response->json('url'),
        ];
    }

    public function verifyAndActivateStripeSession(Company $company, string $sessionId): Subscription
    {
        $secret = (string) config('stitch_clean.gateways.stripe.secret');

        if ($secret === '' || $sessionId === '') {
            throw ValidationException::withMessages([
                'gateway' => ['Stripe verification failed because credentials or session ID are missing.'],
            ]);
        }

        $response = Http::withToken($secret)
            ->timeout(12)
            ->get("https://api.stripe.com/v1/checkout/sessions/{$sessionId}");

        if (! $response->successful()) {
            throw ValidationException::withMessages([
                'gateway' => ['Unable to verify Stripe payment session.'],
            ]);
        }

        $session = $response->json();

        if (($session['payment_status'] ?? null) !== 'paid') {
            throw ValidationException::withMessages([
                'gateway' => ['Stripe payment is not completed yet.'],
            ]);
        }

        $metaCompanyId = (int) ($session['metadata']['company_id'] ?? 0);
        $planSlug = (string) ($session['metadata']['plan_slug'] ?? '');

        if ($metaCompanyId !== (int) $company->id || $planSlug === '') {
            throw ValidationException::withMessages([
                'gateway' => ['Stripe session metadata does not match this shop.'],
            ]);
        }

        $plan = Plan::query()->where('slug', $planSlug)->firstOrFail();
        $transactionId = (string) ($session['payment_intent'] ?? $sessionId);
        $currency = strtoupper((string) ($session['currency'] ?? $session['metadata']['saas_currency'] ?? app(PlatformSettingsService::class)->saasCurrency()));

        return $this->activatePlan($company, $plan, 'stripe', $transactionId, $currency);
    }

    public function activatePlan(
        Company $company,
        Plan $plan,
        string $gateway = 'razorpay',
        ?string $transactionId = null,
        string $currency = 'INR'
    ): Subscription {
        return DB::transaction(function () use ($company, $plan, $gateway, $transactionId, $currency): Subscription {
            if (! empty($transactionId)) {
                $existingPayment = SaasPayment::query()
                    ->where('company_id', $company->id)
                    ->where('transaction_id', $transactionId)
                    ->where('status', 'captured')
                    ->with('subscription.plan')
                    ->first();

                if ($existingPayment?->subscription !== null) {
                    return $existingPayment->subscription;
                }
            }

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

            $amount = $plan->priceForCurrency($currency);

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

        if (empty($secret) || empty($signature)) {
            return false;
        }

        $expected = hash_hmac('sha256', $rawBody, (string) $secret);

        return hash_equals($expected, $signature);
    }

    public function verifyStripeSignature(string $rawBody, ?string $signatureHeader): bool
    {
        $secret = config('stitch_clean.gateways.stripe.webhook_secret');

        if (empty($secret) || empty($signatureHeader)) {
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

        if (abs(time() - (int) $parts['t']) > 300) {
            return false;
        }

        $expected = hash_hmac('sha256', $parts['t'].'.'.$rawBody, (string) $secret);

        return hash_equals($expected, $parts['v1']);
    }
}
