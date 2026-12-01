<?php

namespace App\Modules\AuthTenant\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\AuthTenant\Http\Requests\LoginRequest;
use App\Modules\AuthTenant\Http\Requests\RegisterShopRequest;
use App\Modules\AuthTenant\Models\Company;
use App\Modules\AuthTenant\Services\CredentialAuthService;
use App\Modules\AuthTenant\Services\ShopOnboardingService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthApiController extends Controller
{
    public function registerShop(RegisterShopRequest $request, ShopOnboardingService $onboarding): JsonResponse
    {
        $result = $onboarding->registerShop($request->validated());
        $token = $result['user']->createToken($request->input('device_name', 'mobile-app'))->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $result['user'],
            'company' => $result['company'],
            'branch' => $result['branch'],
        ], 201);
    }

    public function login(LoginRequest $request, CredentialAuthService $authService): JsonResponse
    {
        $user = $authService->authenticate(
            $request->string('login')->toString(),
            $request->string('password')->toString(),
        );

        $token = $user->createToken($request->input('device_name', 'mobile-app'))->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user->load('currentCompany'),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }

    public function me(Request $request, TenantContext $tenantContext): JsonResponse
    {
        $user = $request->user();
        $company = Company::query()
            ->with(['branches', 'activeSubscription.plan'])
            ->find($tenantContext->companyId());

        return response()->json([
            'user' => $user,
            'company' => $company,
            'active_branch_id' => $tenantContext->branchId(),
            'roles' => $user?->getRoleNames() ?? [],
        ]);
    }
}
