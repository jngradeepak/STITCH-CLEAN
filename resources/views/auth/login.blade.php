@extends('layouts.guest')

@section('title', __('Sign In') . ' — ' . config('app.name', 'Stitch & Clean'))

@section('content')
    <h1 class="text-xl font-semibold text-slate-900">{{ __('Sign in to your shop') }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __('Use your email or registered mobile number.') }}</p>

    @if (session('status'))
        <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-700">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.attempt') }}" class="mt-5 space-y-4">
        @csrf
        <div>
            <label for="login" class="block text-sm font-medium text-slate-600">{{ __('Email or Mobile Number') }}</label>
            <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus
                   class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-500 focus:border-blue-950 focus:outline-none"
                   placeholder="">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-600">{{ __('Password') }}</label>
            <input id="password" name="password" type="password" required
                   class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-500 focus:border-blue-950 focus:outline-none">
        </div>

        <div class="flex items-center justify-between text-sm">
            <label class="flex items-center gap-2 text-slate-600">
                <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 bg-white text-blue-600">
                {{ __('Keep me signed in') }}
            </label>
            <a href="{{ route('password.request') }}" class="font-medium text-blue-600 hover:underline">{{ __('Forgot password?') }}</a>
        </div>

        <button type="submit"
                class="w-full rounded-lg bg-blue-950 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-blue-900">
            {{ __('Sign In') }}
        </button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-500">
        {{ __('New shop?') }}
        <a href="{{ route('register') }}" class="font-medium text-blue-600 hover:underline">{{ __('Register your shop') }}</a>
    </p>

    @php
        $showDemoQuickFill = false;
        if (! app()->isProduction()) {
            try {
                $showDemoQuickFill = \Illuminate\Support\Facades\Schema::hasTable('users')
                    && \App\Models\User::query()->where('email', 'owner@stitchclean.com')->exists();
            } catch (\Throwable) {
                $showDemoQuickFill = false;
            }
        }
    @endphp

    @if ($showDemoQuickFill)
        <div class="mt-6 rounded-xl border border-blue-100 bg-blue-50/60 p-4 text-xs">
            <div class="font-semibold text-blue-900">Demo Quick-Fill Accounts (Password: <span class="font-mono">Password123</span>)</div>
            <div class="mt-2.5 grid grid-cols-2 gap-2">
                <button type="button" data-demo-email="owner@stitchclean.com"
                        class="demo-fill-btn rounded-lg border border-blue-200 bg-white px-2.5 py-1.5 font-medium text-blue-700 hover:bg-blue-100">
                    Shop Owner
                </button>
                <button type="button" data-demo-email="counter@stitchclean.com"
                        class="demo-fill-btn rounded-lg border border-blue-200 bg-white px-2.5 py-1.5 font-medium text-blue-700 hover:bg-blue-100">
                    Counter Staff
                </button>
                <button type="button" data-demo-email="karigar@stitchclean.com"
                        class="demo-fill-btn rounded-lg border border-blue-200 bg-white px-2.5 py-1.5 font-medium text-blue-700 hover:bg-blue-100">
                    Master Karigar
                </button>
                <button type="button" data-demo-email="admin@stitchclean.com"
                        class="demo-fill-btn rounded-lg border border-blue-200 bg-white px-2.5 py-1.5 font-medium text-blue-700 hover:bg-blue-100">
                    Super Admin
                </button>
            </div>
        </div>
        <script>
            document.querySelectorAll('.demo-fill-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    document.getElementById('login').value = btn.getAttribute('data-demo-email');
                    document.getElementById('password').value = 'Password123';
                });
            });
        </script>
    @endif
@endsection
