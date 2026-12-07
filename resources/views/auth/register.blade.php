@extends('layouts.guest')

@section('title', __('Register Shop') . ' — ' . config('app.name', 'Stitch & Clean'))

@section('content')
    <h1 class="text-xl font-semibold text-slate-900">{{ __('Create your shop account') }}</h1>
    <p class="mt-1 text-sm text-slate-500">{{ __('Start with a 30-day free trial. Ready in 30 seconds.') }}</p>

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-700">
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
                <label for="owner_name" class="block text-sm font-medium text-slate-600">{{ __('Your Name') }}</label>
                <input id="owner_name" name="owner_name" type="text" value="{{ old('owner_name') }}" required
                       class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:outline-none">
            </div>
            <div>
                <label for="phone" class="block text-sm font-medium text-slate-600">{{ __('Mobile Number') }}</label>
                <input id="phone" name="phone" type="text" value="{{ old('phone') }}" required
                       class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:outline-none">
            </div>
        </div>

        <div>
            <label for="shop_name" class="block text-sm font-medium text-slate-600">{{ __('Shop / Boutique Name') }}</label>
            <input id="shop_name" name="shop_name" type="text" value="{{ old('shop_name') }}" required
                   class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:outline-none">
        </div>

        @php
            $registerCountries = config('stitch_clean.countries', []);
            $registerCurrencies = config('stitch_clean.currencies', ['INR' => 'INR', 'USD' => 'USD']);
        @endphp

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="email" class="block text-sm font-medium text-slate-600">{{ __('Email') }}</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required
                       class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:outline-none">
            </div>
            <div>
                <label for="country_code" class="block text-sm font-medium text-slate-600">{{ __('Country') }}</label>
                <select id="country_code" name="country_code"
                        class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:outline-none">
                    <option value="">{{ __('Select Country') }}</option>
                    @foreach ($registerCountries as $code => $preset)
                        <option value="{{ $code }}"
                                data-currency="{{ $preset['currency'] }}"
                                @selected(old('country_code') === $code)>
                            {{ $preset['name'] }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="currency" class="block text-sm font-medium text-slate-600">{{ __('Currency') }}</label>
                <select id="currency" name="currency"
                        class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:outline-none">
                    @foreach ($registerCurrencies as $code => $label)
                        <option value="{{ $code }}" @selected(old('currency', 'USD') === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tax_mode" class="block text-sm font-medium text-slate-600">{{ __('Billing Mode') }}</label>
                <select id="tax_mode" name="tax_mode"
                        class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:outline-none">
                    <option value="non_gst" @selected(old('tax_mode', 'non_gst') === 'non_gst')>{{ __('No Tax (Standard Receipt)') }}</option>
                    <option value="gst" @selected(old('tax_mode') === 'gst')>{{ __('Tax Enabled (GST / VAT / Sales Tax)') }}</option>
                </select>
            </div>
        </div>

        <script>
            (function () {
                const countryEl = document.getElementById('country_code');
                const currencyEl = document.getElementById('currency');
                if (countryEl && currencyEl) {
                    countryEl.addEventListener('change', function () {
                        const opt = countryEl.options[countryEl.selectedIndex];
                        const cur = opt ? opt.getAttribute('data-currency') : null;
                        if (cur) currencyEl.value = cur;
                    });
                }
            })();
        </script>

        <div>
            <label for="address" class="block text-sm font-medium text-slate-600">{{ __('Shop Address (Optional)') }}</label>
            <input id="address" name="address" type="text" value="{{ old('address') }}"
                   class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:outline-none">
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="password" class="block text-sm font-medium text-slate-600">{{ __('Password') }}</label>
                <input id="password" name="password" type="password" required
                       class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:outline-none">
            </div>
            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-slate-600">{{ __('Confirm Password') }}</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required
                       class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:outline-none">
            </div>
        </div>

        <button type="submit"
                class="w-full rounded-lg bg-blue-950 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-blue-900">
            {{ __('Create Shop & Launch Dashboard') }}
        </button>
    </form>

    <p class="mt-5 text-center text-sm text-slate-500">
        {{ __('Already registered?') }}
        <a href="{{ route('login') }}" class="font-medium text-blue-600 hover:underline">{{ __('Sign in') }}</a>
    </p>
@endsection
