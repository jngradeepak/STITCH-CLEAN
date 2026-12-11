<?php

namespace App\Modules\Subscriptions\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\AuthTenant\Models\Company;
use App\Modules\AuthTenant\Services\PlatformSettingsService;
use App\Modules\Subscriptions\Models\Plan;
use App\Modules\Subscriptions\Services\SubscriptionService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionApiController extends Controller
{
    public function plans(PlatformSettingsService $settingsService): JsonResponse
    {
        $saasCurrency = $settingsService->saasCurrency();

        return response()->json([
            'saas_currency' => $saasCurrency,
            'saas_currency_symbol' => $settingsService->currencySymbol($saasCurrency),
            'plans' => Plan::query()->where('is_active', true)->orderedByPrice($saasCurrency)->get(),
        ]);
    }

    public function status(
        Request $request,
        TenantContext $tenantContext,
        SubscriptionService $subscriptionService
    ): JsonResponse {
        abort_unless($request->user()?->can('shop.manage'), 403);

        $company = Company::query()
            ->with('activeSubscription.plan')
            ->findOrFail($tenantContext->companyId());

        return response()->json([
            'deployment_mode' => config('stitch_clean.deployment_mode'),
            'is_self_hosted' => $subscriptionService->isSelfHosted(),
            'monthly_order_count' => $subscriptionService->monthlyOrderCount($company),
            'subscription' => $company->activeSubscription,
        ]);
    }
}
