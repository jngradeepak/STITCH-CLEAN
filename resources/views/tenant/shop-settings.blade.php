@extends('layouts.app')

@section('title', __('Shop Settings'))

@section('content')
    <div class="w-full">
        <h1 class="text-2xl font-bold text-slate-900">{{ __('Shop Settings') }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ __('Update business details, country, currency, tax system (GST / VAT / Sales Tax), and invoice numbering.') }}</p>

        <form method="POST" action="{{ route('tenant.shop.update') }}" enctype="multipart/form-data" class="mt-6 space-y-5 rounded-2xl border border-slate-200 bg-white shadow-xs p-6">
            @csrf
            @method('PUT')

            <div class="flex flex-wrap items-center gap-4 rounded-xl border border-slate-200 bg-slate-50 p-4">
                @if ($company->logo_path)
                    <img src="{{ asset('storage/' . $company->logo_path) }}" alt="{{ $company->name }}"
                         class="h-14 w-14 rounded-xl border border-slate-200 bg-white object-cover">
                @else
                    <div class="flex h-14 w-14 items-center justify-center rounded-xl border border-blue-200 bg-blue-50 font-bold text-blue-700">
                        S&amp;C
                    </div>
                @endif
                <div class="flex-1">
                    <label for="logo" class="block text-sm font-medium text-slate-700">{{ __('Shop Logo (Optional)') }}</label>
                    <input id="logo" name="logo" type="file" accept="image/*"
                           class="mt-1 block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-blue-700 hover:file:bg-blue-100">
                    <p class="mt-1 text-xs text-slate-500">{{ __('Appears in the sidebar, thermal receipts, and A4/A5 PDF invoices.') }}</p>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <label for="name" class="block text-sm font-medium text-slate-600">{{ __('Shop Name') }}</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $company->name) }}" required
                           class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                </div>
                <div>
                    <label for="country_code" class="block text-sm font-medium text-slate-600">{{ __('Country / Region Preset') }}</label>
                    <select id="country_code" name="country_code"
                            class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                        <option value="">{{ __('Select Country (Auto-fill defaults)') }}</option>
                        @foreach ($countries as $code => $preset)
                            <option value="{{ $code }}"
                                    data-currency="{{ $preset['currency'] }}"
                                    data-timezone="{{ $preset['timezone'] }}"
                                    data-phone-code="{{ $preset['phone_code'] }}"
                                    data-tax-label="{{ $preset['tax_label'] }}"
                                    data-tax-id-label="{{ $preset['tax_id_label'] }}"
                                    data-tax-rate="{{ $preset['default_tax_rate'] }}"
                                    @selected(old('country_code', $company->country_code) === $code)>
                                {{ $preset['name'] }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="phone_country_code" class="block text-sm font-medium text-slate-600">{{ __('Country Calling Code (WhatsApp)') }}</label>
                    <input id="phone_country_code" name="phone_country_code" type="text"
                           value="{{ old('phone_country_code', $company->phone_country_code) }}"
                           placeholder="e.g. 91, 1, 44, 971"
                           class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 font-mono text-sm text-slate-900">
                </div>
                <div>
                    <label for="phone" class="block text-sm font-medium text-slate-600">{{ __('Phone') }}</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone', $company->phone) }}"
                           class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                </div>
                <div>
                    <label for="invoice_prefix" class="block text-sm font-medium text-slate-600">{{ __('Invoice Prefix') }}</label>
                    <input id="invoice_prefix" name="invoice_prefix" type="text" value="{{ old('invoice_prefix', $company->invoice_prefix) }}" required
                           class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-mono uppercase text-slate-900">
                </div>
            </div>

            <div>
                <label for="address" class="block text-sm font-medium text-slate-600">{{ __('Address') }}</label>
                <textarea id="address" name="address" rows="2"
                          class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">{{ old('address', $company->address) }}</textarea>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-4">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Global Tax & Currency Settings') }}</div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="tax_mode" class="block text-sm font-medium text-slate-600">{{ __('Tax Mode') }}</label>
                        <select id="tax_mode" name="tax_mode"
                                class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                            <option value="non_gst" @selected(old('tax_mode', $company->tax_mode) === 'non_gst')>{{ __('No Tax (Standard Receipt / Estimate)') }}</option>
                            <option value="gst" @selected(old('tax_mode', $company->tax_mode) === 'gst')>{{ __('Tax Enabled (GST / VAT / Sales Tax)') }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="tax_label" class="block text-sm font-medium text-slate-600">{{ __('Tax Name / Label') }}</label>
                        <input id="tax_label" name="tax_label" type="text"
                               value="{{ old('tax_label', $company->taxLabel()) }}"
                               placeholder="GST / VAT / Sales Tax"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                    </div>
                    <div>
                        <label for="default_tax_rate" class="block text-sm font-medium text-slate-600">{{ __('Default Tax Rate (%)') }}</label>
                        <input id="default_tax_rate" name="default_tax_rate" type="number" step="0.01" min="0" max="50"
                               value="{{ old('default_tax_rate', $company->defaultTaxRate()) }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 font-mono text-sm text-slate-900">
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="tax_id_label" class="block text-sm font-medium text-slate-600">{{ __('Tax ID Label') }}</label>
                        <input id="tax_id_label" name="tax_id_label" type="text"
                               value="{{ old('tax_id_label', $company->taxIdLabel()) }}"
                               placeholder="GSTIN / TRN / VAT No / Tax ID"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                    </div>
                    <div>
                        <label for="gstin" class="block text-sm font-medium text-slate-600">{{ $company->taxIdLabel() }} ({{ __('Optional') }})</label>
                        <input id="gstin" name="gstin" type="text" value="{{ old('gstin', $company->gstin) }}"
                               placeholder="{{ __('Tax Registration Number') }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="currency" class="block text-sm font-medium text-slate-600">{{ __('Currency') }}</label>
                        <select id="currency" name="currency"
                                class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                            @foreach ($currencies as $code => $label)
                                <option value="{{ $code }}" @selected(old('currency', $company->currency) === $code)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="timezone" class="block text-sm font-medium text-slate-600">{{ __('Timezone') }}</label>
                        <select id="timezone" name="timezone"
                                class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                            @foreach ($timezones as $tz)
                                <option value="{{ $tz }}" @selected(old('timezone', $company->timezone) === $tz)>{{ $tz }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <button type="submit" class="rounded-lg bg-blue-950 px-5 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-blue-900">
                {{ __('Save Changes') }}
            </button>
        </form>
    </div>

    <script>
        (function () {
            const countrySelect = document.getElementById('country_code');
            if (!countrySelect) return;

            countrySelect.addEventListener('change', function () {
                const opt = countrySelect.options[countrySelect.selectedIndex];
                if (!opt || !opt.value) return;

                const currency = opt.getAttribute('data-currency');
                const timezone = opt.getAttribute('data-timezone');
                const phoneCode = opt.getAttribute('data-phone-code');
                const taxLabel = opt.getAttribute('data-tax-label');
                const taxIdLabel = opt.getAttribute('data-tax-id-label');
                const taxRate = opt.getAttribute('data-tax-rate');

                if (currency) document.getElementById('currency').value = currency;
                if (timezone) document.getElementById('timezone').value = timezone;
                if (phoneCode !== null) document.getElementById('phone_country_code').value = phoneCode;
                if (taxLabel) document.getElementById('tax_label').value = taxLabel;
                if (taxIdLabel) document.getElementById('tax_id_label').value = taxIdLabel;
                if (taxRate !== null) document.getElementById('default_tax_rate').value = taxRate;
            });
        })();
    </script>
@endsection
