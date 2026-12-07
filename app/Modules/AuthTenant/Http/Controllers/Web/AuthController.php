<?php

namespace App\Modules\AuthTenant\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\AuthTenant\Enums\UserRole;
use App\Modules\AuthTenant\Http\Requests\LoginRequest;
use App\Modules\AuthTenant\Http\Requests\RegisterShopRequest;
use App\Modules\AuthTenant\Services\CredentialAuthService;
use App\Modules\AuthTenant\Services\ShopOnboardingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request, CredentialAuthService $authService): RedirectResponse
    {
        $user = $authService->authenticate(
            $request->string('login')->toString(),
            $request->string('password')->toString(),
        );

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $defaultRoute = $user->role_type === UserRole::SUPER_ADMIN->value
            ? route('admin.dashboard')
            : route('dashboard');

        return redirect()->intended($defaultRoute);
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(RegisterShopRequest $request, ShopOnboardingService $onboarding): RedirectResponse
    {
        $result = $onboarding->registerShop($request->validated());

        Auth::login($result['user']);
        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('status', 'Welcome to '.config('app.name', 'Stitch & Clean').'! Your shop has been created.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
