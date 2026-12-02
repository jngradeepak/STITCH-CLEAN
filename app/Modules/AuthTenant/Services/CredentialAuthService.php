<?php

namespace App\Modules\AuthTenant\Services;

use App\Models\User;
use App\Modules\AuthTenant\Enums\UserRole;
use App\Modules\AuthTenant\Models\CompanyUser;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Shared credential verification for Web session and Sanctum API logins.
 */
class CredentialAuthService
{
    /**
     * @throws ValidationException
     */
    public function authenticate(string $login, string $password): User
    {
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        $user = User::query()->where($field, trim($login))->first();

        if ($user === null || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'login' => ['Invalid email/phone or password.'],
            ]);
        }

        if ($user->status !== 'active') {
            throw ValidationException::withMessages([
                'login' => ['This account is currently inactive. Please contact your shop owner.'],
            ]);
        }

        if ($user->role_type === UserRole::SUPER_ADMIN->value) {
            return $user;
        }

        $hasActiveMembership = CompanyUser::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->whereHas('company', fn ($q) => $q->where('status', 'active'))
            ->exists();

        if (! $hasActiveMembership) {
            throw ValidationException::withMessages([
                'login' => ['No active shop membership is linked to this account.'],
            ]);
        }

        return $user;
    }
}
