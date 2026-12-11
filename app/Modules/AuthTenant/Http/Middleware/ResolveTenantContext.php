<?php

namespace App\Modules\AuthTenant\Http\Middleware;

use App\Modules\AuthTenant\Enums\UserRole;
use App\Modules\AuthTenant\Models\CompanyUser;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the authenticated user's active company and branch into TenantContext.
 */
class ResolveTenantContext
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        if ($user->status !== 'active') {
            return $this->denyAccess($request, 'Your account is currently inactive.');
        }

        $membership = CompanyUser::withoutGlobalScopes()
            ->with('company')
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->when(
                $user->current_company_id !== null,
                fn ($query) => $query->where('company_id', $user->current_company_id)
            )
            ->first();

        if ($membership === null) {
            if ($user->role_type === UserRole::SUPER_ADMIN->value) {
                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json(['message' => 'Super Admin account has no tenant shop context.'], 403);
                }

                return redirect()->route('admin.dashboard');
            }

            return $this->denyAccess($request, 'No active shop membership found for this account.');
        }

        if ($membership->company === null || $membership->company->status !== 'active') {
            return $this->denyAccess($request, 'This shop account is currently suspended. Please contact platform support.');
        }

        if ((int) $user->current_company_id !== (int) $membership->company_id) {
            $user->forceFill(['current_company_id' => $membership->company_id])->save();
        }

        $this->tenantContext->setCompanyId((int) $membership->company_id);
        $this->tenantContext->setBranchId($membership->branch_id !== null ? (int) $membership->branch_id : null);

        return $next($request);
    }

    private function denyAccess(Request $request, string $message): Response
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['message' => $message], 403);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['login' => $message]);
    }
}
