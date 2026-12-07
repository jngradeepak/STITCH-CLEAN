@extends('layouts.guest')

@section('title', __('Set New Password') . ' — ' . config('app.name', 'Stitch & Clean'))

@section('content')
    <h1 class="text-xl font-semibold text-slate-900">{{ __('Choose a new password') }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __('Set a new password for your :app account.', ['app' => config('app.name', 'Stitch & Clean')]) }}</p>

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" class="mt-5 space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="email" class="block text-sm font-medium text-slate-600">{{ __('Email Address') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autofocus
                   class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-950 focus:outline-none">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-600">{{ __('New Password') }}</label>
            <input id="password" name="password" type="password" required
                   class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-950 focus:outline-none">
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-slate-600">{{ __('Confirm New Password') }}</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required
                   class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-950 focus:outline-none">
        </div>

        <button type="submit"
                class="w-full rounded-lg bg-blue-950 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-blue-900">
            {{ __('Update Password') }}
        </button>
    </form>
@endsection
