@extends('layouts.guest')

@section('title', 'Register Shop — Stitch & Clean')

@section('content')
    <h1 class="text-xl font-semibold text-white">Create your shop account</h1>
    <p class="mt-1 text-sm text-slate-400">Start with a 30-day free trial. Ready in 30 seconds.</p>

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-rose-500/30 bg-rose-500/10 px-3 py-2 text-sm text-rose-300">
            <ul class="list-disc space-y-1 pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('register.store') }}" class="mt-5 space-y-4">
        @csrf
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="owner_name" class="block text-sm font-medium text-slate-300">Your Name</label>
                <input id="owner_name" name="owner_name" type="text" value="{{ old('owner_name') }}" required
                       class="mt-1.5 w-full rounded-lg border border-slate-700 bg-slate-950 px-3.5 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none">
            </div>
            <div>
                <label for="phone" class="block text-sm font-medium text-slate-300">Mobile Number</label>
                <input id="phone" name="phone" type="text" value="{{ old('phone') }}" required
                       class="mt-1.5 w-full rounded-lg border border-slate-700 bg-slate-950 px-3.5 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none">
            </div>
        </div>

        <div>
            <label for="shop_name" class="block text-sm font-medium text-slate-300">Shop / Boutique Name</label>
            <input id="shop_name" name="shop_name" type="text" value="{{ old('shop_name') }}" required
                   class="mt-1.5 w-full rounded-lg border border-slate-700 bg-slate-950 px-3.5 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none"
                   placeholder="Royal Tailors & Dry Cleaners">
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="email" class="block text-sm font-medium text-slate-300">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required
                       class="mt-1.5 w-full rounded-lg border border-slate-700 bg-slate-950 px-3.5 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none">
            </div>
            <div>
                <label for="tax_mode" class="block text-sm font-medium text-slate-300">Billing Mode</label>
                <select id="tax_mode" name="tax_mode"
                        class="mt-1.5 w-full rounded-lg border border-slate-700 bg-slate-950 px-3.5 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none">
                    <option value="non_gst" @selected(old('tax_mode', 'non_gst') === 'non_gst')>Non-GST (Estimate)</option>
                    <option value="gst" @selected(old('tax_mode') === 'gst')>GST Invoice</option>
                </select>
            </div>
        </div>

        <div>
            <label for="address" class="block text-sm font-medium text-slate-300">Shop Address (Optional)</label>
            <input id="address" name="address" type="text" value="{{ old('address') }}"
                   class="mt-1.5 w-full rounded-lg border border-slate-700 bg-slate-950 px-3.5 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none"
                   placeholder="Main Bazaar, Sirsa, Haryana">
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="password" class="block text-sm font-medium text-slate-300">Password</label>
                <input id="password" name="password" type="password" required
                       class="mt-1.5 w-full rounded-lg border border-slate-700 bg-slate-950 px-3.5 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none">
            </div>
            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-slate-300">Confirm Password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required
                       class="mt-1.5 w-full rounded-lg border border-slate-700 bg-slate-950 px-3.5 py-2 text-sm text-white focus:border-emerald-500 focus:outline-none">
            </div>
        </div>

        <button type="submit"
                class="w-full rounded-lg bg-emerald-500 px-4 py-2.5 text-sm font-semibold text-slate-950 hover:bg-emerald-400">
            Create Shop &amp; Launch Dashboard
        </button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-400">
        Already registered?
        <a href="{{ route('login') }}" class="font-medium text-emerald-400 hover:underline">Sign in</a>
    </p>
@endsection
