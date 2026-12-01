<?php

namespace App\Modules\Subscriptions\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\AuthTenant\Models\Company;
use App\Modules\Subscriptions\Models\Plan;
use App\Modules\Subscriptions\Models\SaasPayment;
use App\Modules\Subscriptions\Services\SubscriptionService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function index(
        Request $request,
        TenantContext $tenantContext,
        SubscriptionService $subscriptionService
    ): View {
        abort_unless($request->user()?->can('shop.manage'), 403);

        $company = Company::query()
            ->with('activeSubscription.plan')
            ->findOrFail($tenantContext->companyId());

        return view('billing.index', [
            'company' => $company,
            'plans' => Plan::query()->where('is_active', true)->orderBy('price_inr')->get(),
            'isSelfHosted' => $subscriptionService->isSelfHosted(),
            'monthlyOrderCount' => $subscriptionService->monthlyOrderCount($company),
            'payments' => SaasPayment::query()
                ->where('company_id', $company->id)
                ->with('subscription.plan')
                ->latest('id')
                ->limit(10)
                ->get(),
        ]);
    }

    public function subscribe(
        Request $request,
        TenantContext $tenantContext,
        SubscriptionService $subscriptionService
    ): RedirectResponse {
        abort_unless($request->user()?->can('shop.manage'), 403);

        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'gateway' => ['required', 'in:razorpay,stripe'],
            'transaction_id' => ['nullable', 'string', 'max:120'],
        ]);

        $company = Company::query()->findOrFail($tenantContext->companyId());
        $plan = Plan::query()->findOrFail($validated['plan_id']);

        $subscriptionService->activatePlan(
            $company,
            $plan,
            $validated['gateway'],
            $validated['transaction_id'] ?? null,
            $company->currency === 'USD' ? 'USD' : 'INR'
        );

        return redirect()->route('billing.index')
            ->with('status', "Activated {$plan->name} via {$validated['gateway']}.");
    }
}
