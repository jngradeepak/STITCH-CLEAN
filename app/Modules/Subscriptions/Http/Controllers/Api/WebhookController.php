<?php

namespace App\Modules\Subscriptions\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\AuthTenant\Models\Company;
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

        $metadata = $request->input('data.object.metadata', []);
        $companyId = $metadata['company_id'] ?? null;
        $planSlug = $metadata['plan_slug'] ?? null;
        $txId = $request->input('data.object.id');

        if ($companyId && $planSlug) {
            $company = Company::query()->find($companyId);
            $plan = Plan::query()->where('slug', $planSlug)->first();

            if ($company && $plan) {
                $subscriptionService->activatePlan($company, $plan, 'stripe', $txId, 'USD');
            }
        }

        return response()->json(['received' => true]);
    }
}
