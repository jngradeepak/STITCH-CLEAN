@extends('layouts.guest')

@section('title', 'Sign In — Stitch & Clean')

@section('content')
    <h1 class="text-xl font-semibold text-slate-900">Sign in to your shop</h1>
    <p class="mt-1 text-sm text-slate-500">Use your email or registered mobile number.</p>

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.attempt') }}" class="mt-5 space-y-4">
        @csrf
        <div>
            <label for="login" class="block text-sm font-medium text-slate-600">Email or Mobile Number</label>
            <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus
                   class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-500 focus:border-blue-600 focus:outline-none"
                   placeholder="owner@shop.com or 9876543210">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-600">Password</label>
            <input id="password" name="password" type="password" required
                   class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-500 focus:border-blue-600 focus:outline-none">
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 bg-white text-blue-600">
            Keep me signed in
        </label>

        <button type="submit"
                class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-slate-900 shadow-xs hover:bg-blue-700">
            Sign In
        </button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-500">
        New shop?
        <a href="{{ route('register') }}" class="font-medium text-blue-600 hover:underline">Register your shop</a>
    </p>
@endsection
