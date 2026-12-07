@extends('layouts.guest')

@section('title', __('Forgot Password') . ' — ' . config('app.name', 'Stitch & Clean'))

@section('content')
    <h1 class="text-xl font-semibold text-slate-900">{{ __('Reset your password') }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __('Enter your registered email address and we will send a password reset link.') }}</p>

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

    <form method="POST" action="{{ route('password.email') }}" class="mt-5 space-y-4">
        @csrf
        <div>
            <label for="email" class="block text-sm font-medium text-slate-600">{{ __('Email Address') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                   class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-500 focus:border-blue-950 focus:outline-none"
                   placeholder="owner@shop.com">
        </div>

        <button type="submit"
                class="w-full rounded-lg bg-blue-950 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-blue-900">
            {{ __('Send Password Reset Link') }}
        </button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-500">
        {{ __('Remembered your password?') }}
        <a href="{{ route('login') }}" class="font-medium text-blue-600 hover:underline">{{ __('Back to Sign In') }}</a>
    </p>
@endsection
