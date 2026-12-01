@extends('layouts.guest')

@section('title', 'Sign In — Stitch & Clean')

@section('content')
    <h1 class="text-xl font-semibold text-white">Sign in to your shop</h1>
    <p class="mt-1 text-sm text-slate-400">Use your email or registered mobile number.</p>

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-rose-500/30 bg-rose-500/10 px-3 py-2 text-sm text-rose-300">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.attempt') }}" class="mt-5 space-y-4">
        @csrf
        <div>
            <label for="login" class="block text-sm font-medium text-slate-300">Email or Mobile Number</label>
            <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus
                   class="mt-1.5 w-full rounded-lg border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none"
                   placeholder="owner@shop.com or 9876543210">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-300">Password</label>
            <input id="password" name="password" type="password" required
                   class="mt-1.5 w-full rounded-lg border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none">
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-300">
            <input type="checkbox" name="remember" value="1" class="rounded border-slate-700 bg-slate-950 text-emerald-500">
            Keep me signed in
        </label>

        <button type="submit"
                class="w-full rounded-lg bg-emerald-500 px-4 py-2.5 text-sm font-semibold text-slate-950 hover:bg-emerald-400">
            Sign In
        </button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-400">
        New shop?
        <a href="{{ route('register') }}" class="font-medium text-emerald-400 hover:underline">Register your shop</a>
    </p>
@endsection
