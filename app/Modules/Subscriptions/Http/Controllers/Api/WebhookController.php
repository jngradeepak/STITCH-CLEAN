<?php

namespace App\Modules\Subscriptions\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\AuthTenant\Models\Company;
use App\Modules\AuthTenant\Services\PlatformSettingsService;
use App\Modules\Subscriptions\Models\Plan;
use App\Modules\Subscriptions\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function razorpay(Request $request, SubscriptionService $subscriptionService): JsonResponse
    {
        if (! $subscriptionService->verifyRazorpaySignature($request->getContent(), $request->header('X-Razorpay-Signature'))) {
            return response()->json(['message' => 'Invalid Razorpay signature.'], 401);
        }

        $event = $request->input('event');
        if ($event !== null && ! in_array($event, ['payment.captured', 'order.paid'], true)) {
            return response()->json(['received' => true, 'ignored' => true]);
        }

        $paymentStatus = $request->input('payload.payment.entity.status');
        if ($paymentStatus !== null && $paymentStatus !== 'captured') {
            return response()->json(['received' => true, 'ignored' => true]);
        }

        $notes = $request->input('payload.payment.entity.notes', []);
        $companyId = $notes['company_id'] ?? null;
        $planSlug = $notes['plan_slug'] ?? null;
        $paymentId = $request->input('payload.payment.entity.id');

        if ($companyId && $planSlug) {
            $company = Company::query()->find($companyId);
            $plan = Plan::query()->where('slug', $planSlug)->first();

            if ($company && $plan) {
                $subscriptionService->activatePlan($company, $plan, 'razorpay', $paymentId, 'INR');
            }
        }

        return response()->json(['received' => true]);
    }

    public function stripe(Request $request, SubscriptionService $subscriptionService): JsonResponse
    {
        if (! $subscriptionService->verifyStripeSignature($request->getContent(), $request->header('Stripe-Signature'))) {
            return response()->json(['message' => 'Invalid Stripe signature.'], 401);
        }

        $eventType = $request->input('type');
        if ($eventType !== null && ! in_array($eventType, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)) {
            return response()->json(['received' => true, 'ignored' => true]);
        }

        $paymentStatus = $request->input('data.object.payment_status');
        if ($paymentStatus !== null && $paymentStatus !== 'paid') {
            return response()->json(['received' => true, 'ignored' => true]);
        }

        $metadata = $request->input('data.object.metadata', []);
        $companyId = $metadata['company_id'] ?? null;
        $planSlug = $metadata['plan_slug'] ?? null;
        $txId = $request->input('data.object.payment_intent') ?: $request->input('data.object.id');

        if ($companyId && $planSlug) {
            $company = Company::query()->find($companyId);
            $plan = Plan::query()->where('slug', $planSlug)->first();

            if ($company && $plan) {
                $currency = strtoupper((string) ($request->input('data.object.currency')
                    ?: ($metadata['saas_currency'] ?? app(PlatformSettingsService::class)->saasCurrency())));
                $subscriptionService->activatePlan($company, $plan, 'stripe', $txId, $currency);
            }
        }

        return response()->json(['received' => true]);
    }
}
