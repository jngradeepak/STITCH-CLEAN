@extends('layouts.app')

@section('title', __('My Profile'))

@section('content')
    @php
        $initials = collect(explode(' ', trim((string) $user->name)))
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('') ?: 'U';
    @endphp

    <div class="w-full space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-6">
            <div class="flex items-center gap-4">
                <span class="inline-flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-blue-950 text-lg font-bold text-white shadow-sm">
                    {{ $initials }}
                </span>
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">{{ $user->name }}</h1>
                    <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                        <span class="rounded-full bg-blue-50 px-2.5 py-0.5 font-semibold text-blue-700">{{ $roleLabel }}</span>
                        @if ($company)
                            <span>&bull; {{ $company->name }}</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            {{-- Profile Details Form --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-base font-semibold text-slate-900">{{ __('Profile Information') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ __('Update your display name, email address, and mobile number.') }}</p>
                </div>

                <form method="POST" action="{{ route('profile.update') }}" class="mt-5 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="profile_name" class="block text-sm font-medium text-slate-600">{{ __('Full Name') }}</label>
                        <input id="profile_name" name="name" type="text" value="{{ old('name', $user->name) }}" required
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:outline-none">
                    </div>

                    <div>
                        <label for="profile_email" class="block text-sm font-medium text-slate-600">{{ __('Email Address') }}</label>
                        <input id="profile_email" name="email" type="email" value="{{ old('email', $user->email) }}" required
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:outline-none">
                    </div>

                    <div>
                        <label for="profile_phone" class="block text-sm font-medium text-slate-600">{{ __('Mobile / Phone') }}</label>
                        <input id="profile_phone" name="phone" type="text" value="{{ old('phone', $user->phone) }}"
                               placeholder="e.g., 9876543210"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 font-mono text-sm text-slate-900 focus:border-blue-950 focus:outline-none">
                    </div>

                    <div class="pt-2">
                        <button type="submit"
                                class="rounded-lg bg-blue-950 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-blue-900">
                            {{ __('Save Profile') }}
                        </button>
                    </div>
                </form>
            </section>

            {{-- Change Password Form --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-base font-semibold text-slate-900">{{ __('Change Password') }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ __('Use a strong password with at least 8 characters to keep your account secure.') }}</p>
                </div>

                <form method="POST" action="{{ route('profile.password') }}" class="mt-5 space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="current_password" class="block text-sm font-medium text-slate-600">{{ __('Current Password') }}</label>
                        <input id="current_password" name="current_password" type="password" required autocomplete="current-password"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:outline-none">
                    </div>

                    <div>
                        <label for="new_password" class="block text-sm font-medium text-slate-600">{{ __('New Password') }}</label>
                        <input id="new_password" name="password" type="password" required minlength="8" autocomplete="new-password"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:outline-none">
                    </div>

                    <div>
                        <label for="new_password_confirmation" class="block text-sm font-medium text-slate-600">{{ __('Confirm New Password') }}</label>
                        <input id="new_password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:outline-none">
                    </div>

                    <div class="pt-2">
                        <button type="submit"
                                class="rounded-lg bg-blue-950 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-blue-900">
                            {{ __('Update Password') }}
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </div>
@endsection
