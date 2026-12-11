<?php

namespace App\Modules\Subscriptions\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\AuthTenant\Models\Company;
use App\Modules\AuthTenant\Services\PlatformSettingsService;
use App\Modules\Subscriptions\Models\Plan;
use App\Modules\Subscriptions\Models\SaasPayment;
use App\Modules\Subscriptions\Services\SubscriptionService;
use App\Support\Pagination\PaginatorHelper;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function index(
        Request $request,
        TenantContext $tenantContext,
        SubscriptionService $subscriptionService,
        PlatformSettingsService $settingsService
    ): View {
        abort_unless($request->user()?->can('shop.manage'), 403);

        $company = Company::query()
            ->with('activeSubscription.plan')
            ->findOrFail($tenantContext->companyId());

        $perPage = PaginatorHelper::resolvePerPage($request, 10);
        $saasCurrency = $settingsService->saasCurrency();

        return view('billing.index', [
            'company' => $company,
            'plans' => Plan::query()->where('is_active', true)->orderedByPrice($saasCurrency)->get(),
            'saasCurrency' => $saasCurrency,
            'settingsService' => $settingsService,
            'isSelfHosted' => $subscriptionService->isSelfHosted(),
            'monthlyOrderCount' => $subscriptionService->monthlyOrderCount($company),
            'razorpayConfigured' => ! empty(config('stitch_clean.gateways.razorpay.key')) && ! empty(config('stitch_clean.gateways.razorpay.secret')),
            'stripeConfigured' => ! empty(config('stitch_clean.gateways.stripe.secret')),
            'perPage' => $perPage,
            'payments' => SaasPayment::query()
                ->where('company_id', $company->id)
                ->with('subscription.plan')
                ->latest('id')
                ->paginate($perPage)
                ->withQueryString(),
        ]);
    }

    public function initiateRazorpay(
        Request $request,
        TenantContext $tenantContext,
        SubscriptionService $subscriptionService
    ): JsonResponse {
        abort_unless($request->user()?->can('shop.manage'), 403);

        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
        ]);

        $company = Company::query()->findOrFail($tenantContext->companyId());
        $plan = Plan::query()->where('is_active', true)->findOrFail($validated['plan_id']);

        $order = $subscriptionService->createRazorpayOrder($company, $plan);

        return response()->json([
            ...$order,
            'plan_id' => $plan->id,
            'plan_name' => $plan->name,
            'shop_name' => $company->name,
            'email' => $request->user()?->email,
            'phone' => $company->phone ?? $request->user()?->phone,
        ]);
    }

    public function verifyRazorpay(
        Request $request,
        TenantContext $tenantContext,
        SubscriptionService $subscriptionService
    ): RedirectResponse {
        abort_unless($request->user()?->can('shop.manage'), 403);

        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'razorpay_order_id' => ['required', 'string', 'max:120'],
            'razorpay_payment_id' => ['required', 'string', 'max:120'],
            'razorpay_signature' => ['required', 'string', 'max:255'],
        ]);

        $isValid = $subscriptionService->verifyRazorpayCheckoutSignature(
            $validated['razorpay_order_id'],
            $validated['razorpay_payment_id'],
            $validated['razorpay_signature']
        );

        if (! $isValid) {
            return redirect()->route('billing.index')
                ->withErrors(['gateway' => 'Invalid Razorpay payment signature. Activation rejected.']);
        }

        $company = Company::query()->findOrFail($tenantContext->companyId());
        $plan = Plan::query()->findOrFail($validated['plan_id']);

        $subscriptionService->activatePlan(
            $company,
            $plan,
            'razorpay',
            $validated['razorpay_payment_id'],
            'INR'
        );

        return redirect()->route('billing.index')
            ->with('status', "Payment verified! {$plan->name} activated via Razorpay.");
    }

    public function initiateStripe(
        Request $request,
        TenantContext $tenantContext,
        SubscriptionService $subscriptionService
    ): RedirectResponse {
        abort_unless($request->user()?->can('shop.manage'), 403);

        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
        ]);

        $company = Company::query()->findOrFail($tenantContext->companyId());
        $plan = Plan::query()->where('is_active', true)->findOrFail($validated['plan_id']);

        $successUrl = route('billing.stripe.success').'?session_id={CHECKOUT_SESSION_ID}';
        $cancelUrl = route('billing.index');

        $session = $subscriptionService->createStripeCheckoutSession($company, $plan, $successUrl, $cancelUrl);

        return redirect()->away($session['url']);
    }

    public function stripeSuccess(
        Request $request,
        TenantContext $tenantContext,
        SubscriptionService $subscriptionService
    ): RedirectResponse {
        abort_unless($request->user()?->can('shop.manage'), 403);

        $sessionId = trim($request->string('session_id')->toString());
        $company = Company::query()->findOrFail($tenantContext->companyId());

        $subscription = $subscriptionService->verifyAndActivateStripeSession($company, $sessionId);

        return redirect()->route('billing.index')
            ->with('status', "Payment verified! {$subscription->plan?->name} activated via Stripe.");
    }
}
