<?php

namespace Tests\Feature;

use App\Modules\AuthTenant\Services\ShopOnboardingService;
use App\Modules\OrdersPOS\Enums\OrderStatus;
use App\Modules\OrdersPOS\Services\OrderBookingService;
use App\Modules\OrdersPOS\Services\OrderStatusAndPaymentService;
use App\Modules\Subscriptions\Models\Plan;
use App\Modules\WhatsAppNotifications\Enums\NotificationEvent;
use App\Modules\WhatsAppNotifications\Services\WhatsAppMessageBuilder;
use Database\Seeders\StitchCleanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WhatsAppAndSubscriptionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StitchCleanSeeder::class);
    }

    public function test_whatsapp_click_to_send_en_and_hi_and_pro_api_dispatch(): void
    {
        Http::fake(['https://graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.123']]], 200)]);
        config([
            'stitch_clean.whatsapp.api_url' => 'https://graph.facebook.com/v20.0/12345/messages',
            'stitch_clean.whatsapp.api_token' => 'test-token',
        ]);

        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Owner',
            'shop_name' => 'Sirsa Royal',
            'email' => 'royal@sirsa.in',
            'phone' => '9876543210',
            'password' => 'Password123',
        ]);

        $this->actingAs($shop['user']);

        $order = app(OrderBookingService::class)->book([
            'customer_name' => 'Rohan',
            'customer_phone' => '9812345678',
            'items' => [
                ['garment_name' => 'Coat', 'service_type' => 'dry_clean', 'quantity' => 1, 'unit_price' => 250],
            ],
        ], $shop['user']->id);

        $builder = app(WhatsAppMessageBuilder::class);
        $hiUrl = $builder->buildClickToSendUrl($order, $shop['company'], NotificationEvent::ORDER_READY, 'hi');
        $this->assertStringStartsWith('https://wa.me/919812345678?text=', (string) $hiUrl);

        $this->get("/orders/{$order->id}")
            ->assertOk()
            ->assertSee('WhatsApp (EN)')
            ->assertDontSee('WhatsApp (Hinglish)');

        // Upgrade to Multi-Branch Pro via verified Razorpay Checkout and verify automated API send on status Ready.
        config([
            'stitch_clean.gateways.razorpay.key' => 'rzp_test_key',
            'stitch_clean.gateways.razorpay.secret' => 'rzp_test_secret_key',
        ]);

        Http::fake([
            'https://graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.123']]], 200),
            'https://api.razorpay.com/v1/orders' => Http::response(['id' => 'order_rzp_123', 'amount' => 199900], 200),
        ]);

        $proPlan = Plan::query()->where('slug', 'multi-branch-pro-monthly')->firstOrFail();

        $this->postJson('/billing/checkout/razorpay', [
            'plan_id' => $proPlan->id,
        ])->assertOk()->assertJsonPath('order_id', 'order_rzp_123');

        $checkoutSig = hash_hmac('sha256', 'order_rzp_123|pay_rzp_verified_1', 'rzp_test_secret_key');

        $this->post('/billing/verify/razorpay', [
            'plan_id' => $proPlan->id,
            'razorpay_order_id' => 'order_rzp_123',
            'razorpay_payment_id' => 'pay_rzp_verified_1',
            'razorpay_signature' => 'invalid-signature',
        ])->assertRedirect('/billing')->assertSessionHasErrors('gateway');

        $this->post('/billing/verify/razorpay', [
            'plan_id' => $proPlan->id,
            'razorpay_order_id' => 'order_rzp_123',
            'razorpay_payment_id' => 'pay_rzp_verified_1',
            'razorpay_signature' => $checkoutSig,
        ])->assertRedirect('/billing');

        app(OrderStatusAndPaymentService::class)->updateStatus(
            $order,
            OrderStatus::READY_FOR_DELIVERY,
            'A-1',
            null,
            $shop['user']->id
        );

        Http::assertSent(fn ($request) => str_contains($request->url(), 'graph.facebook.com')
            && $request['to'] === '919812345678');
    }

    public function test_saas_quota_enforcement_self_hosted_bypass_and_webhooks(): void
    {
        $shop = app(ShopOnboardingService::class)->registerShop([
            'owner_name' => 'Starter Owner',
            'shop_name' => 'Starter Shop',
            'email' => 'starter@shop.in',
            'phone' => '9811100000',
            'password' => 'Password123',
        ]);

        $starterPlan = Plan::query()->where('slug', 'starter-monthly')->firstOrFail();
        $starterPlan->update(['max_monthly_orders' => 1]);

        $this->actingAs($shop['user']);
        $booking = app(OrderBookingService::class);

        $booking->book([
            'customer_name' => 'C1',
            'customer_phone' => '9000000001',
            'items' => [['garment_name' => 'Shirt', 'quantity' => 1, 'unit_price' => 300]],
        ]);

        // Second order hits the 1-order SaaS quota.
        try {
            $booking->book([
                'customer_name' => 'C2',
                'customer_phone' => '9000000002',
                'items' => [['garment_name' => 'Shirt', 'quantity' => 1, 'unit_price' => 300]],
            ]);
            $this->fail('Expected ValidationException when monthly order quota is exceeded.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('subscription', $e->errors());
        }

        // Self-hosted license mode bypasses SaaS monthly limits.
        config(['stitch_clean.deployment_mode' => 'self_hosted']);
        $selfHostedOrder = $booking->book([
            'customer_name' => 'C2',
            'customer_phone' => '9000000002',
            'items' => [['garment_name' => 'Shirt', 'quantity' => 1, 'unit_price' => 300]],
        ]);
        $this->assertSame('ORD-1002', $selfHostedOrder->order_number);

        // Razorpay webhook verifies HMAC signature and activates Growth Plan.
        config([
            'stitch_clean.deployment_mode' => 'saas',
            'stitch_clean.gateways.razorpay.webhook_secret' => 'rzp_test_secret',
        ]);

        $payload = json_encode([
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_rzp_999',
                        'notes' => [
                            'company_id' => $shop['company']->id,
                            'plan_slug' => 'growth-monthly',
                        ],
                    ],
                ],
            ],
        ]);

        $this->call('POST', '/api/v1/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => 'bad-sig',
        ], $payload)->assertUnauthorized();

        $validSig = hash_hmac('sha256', (string) $payload, 'rzp_test_secret');
        $this->call('POST', '/api/v1/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_RAZORPAY_SIGNATURE' => $validSig,
        ], $payload)->assertOk();

        $this->assertDatabaseHas('saas_payments', [
            'company_id' => $shop['company']->id,
            'transaction_id' => 'pay_rzp_999',
            'gateway' => 'razorpay',
            'status' => 'captured',
        ]);

        // Empty webhook secrets must fail closed (never allow unauthenticated activation).
        config([
            'stitch_clean.gateways.razorpay.webhook_secret' => null,
            'stitch_clean.gateways.stripe.webhook_secret' => null,
        ]);

        $this->call('POST', '/api/v1/webhooks/razorpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertUnauthorized();

        $this->call('POST', '/api/v1/webhooks/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode(['data' => ['object' => ['id' => 'cs_123', 'metadata' => ['company_id' => $shop['company']->id, 'plan_slug' => 'growth-monthly']]]]))->assertUnauthorized();

        // Stripe webhook ignores unpaid/non-completed events and deduplicates via payment_intent.
        config(['stitch_clean.gateways.stripe.webhook_secret' => 'whsec_test_123']);
        $timestamp = time();

        $expiredPayload = json_encode([
            'type' => 'checkout.session.expired',
            'data' => [
                'object' => [
                    'id' => 'cs_exp_1',
                    'payment_status' => 'unpaid',
                    'metadata' => ['company_id' => $shop['company']->id, 'plan_slug' => 'multi-branch-pro-monthly'],
                ],
            ],
        ]);
        $expiredSig = hash_hmac('sha256', $timestamp.'.'.$expiredPayload, 'whsec_test_123');
        $this->call('POST', '/api/v1/webhooks/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$expiredSig}",
        ], $expiredPayload)->assertOk()->assertJsonPath('ignored', true);

        $this->assertDatabaseMissing('saas_payments', ['transaction_id' => 'cs_exp_1']);

        $paidPayload = json_encode([
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_paid_1',
                    'payment_intent' => 'pi_dedup_1',
                    'payment_status' => 'paid',
                    'metadata' => ['company_id' => $shop['company']->id, 'plan_slug' => 'multi-branch-pro-monthly'],
                ],
            ],
        ]);
        $paidSig = hash_hmac('sha256', $timestamp.'.'.$paidPayload, 'whsec_test_123');

        $this->call('POST', '/api/v1/webhooks/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$paidSig}",
        ], $paidPayload)->assertOk();

        $this->call('POST', '/api/v1/webhooks/stripe', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$paidSig}",
        ], $paidPayload)->assertOk();

        $this->assertDatabaseCount('saas_payments', 2);
        $this->assertDatabaseHas('saas_payments', ['transaction_id' => 'pi_dedup_1', 'gateway' => 'stripe']);
    }
}
