<?php

namespace App\Modules\AuthTenant\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\AuthTenant\Enums\UserRole;
use App\Modules\AuthTenant\Http\Requests\UpdatePasswordRequest;
use App\Modules\AuthTenant\Http\Requests\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        $roleLabel = UserRole::tryFrom((string) $user?->role_type)?->label()
            ?? ucfirst(str_replace('_', ' ', (string) ($user?->role_type ?? 'User')));

        return view('profile.edit', [
            'user' => $user,
            'roleLabel' => $roleLabel,
            'company' => $user?->currentCompany,
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $request->user()->update([
            'name' => trim((string) $validated['name']),
            'email' => trim((string) $validated['email']),
            'phone' => isset($validated['phone']) && trim((string) $validated['phone']) !== ''
                ? trim((string) $validated['phone'])
                : null,
        ]);

        return redirect()->route('profile.edit')
            ->with('status', 'Profile updated successfully.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => $request->validated('password'),
        ]);

        return redirect()->route('profile.edit')
            ->with('status', 'Password updated successfully.');
    }
}
