<?php

namespace App\Modules\AuthTenant\Http\Middleware;

use App\Modules\AuthTenant\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restricts platform administration routes to active Super Admin accounts.
 */
class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $request->expectsJson() || $request->is('api/*')
                ? response()->json(['message' => 'Unauthenticated.'], 401)
                : redirect()->route('login');
        }

        if ($user->status !== 'active' || $user->role_type !== UserRole::SUPER_ADMIN->value) {
            abort(403, 'Platform Super Admin access required.');
        }

        return $next($request);
    }
}
