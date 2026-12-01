@extends('layouts.app')

@section('title', 'Shop Settings')

@section('content')
    <div class="max-w-3xl">
        <h1 class="text-2xl font-bold text-slate-900">Shop Settings</h1>
        <p class="mt-1 text-sm text-slate-500">Update business details, tax mode, and invoice numbering.</p>

        <form method="POST" action="{{ route('tenant.shop.update') }}" class="mt-6 space-y-5 rounded-2xl border border-slate-200 bg-white shadow-xs p-6">
            @csrf
            @method('PUT')

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="block text-sm font-medium text-slate-600">Shop Name</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $company->name) }}" required
                           class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                </div>
                <div>
                    <label for="phone" class="block text-sm font-medium text-slate-600">Phone</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone', $company->phone) }}"
                           class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                </div>
            </div>

            <div>
                <label for="address" class="block text-sm font-medium text-slate-600">Address</label>
                <textarea id="address" name="address" rows="2"
                          class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">{{ old('address', $company->address) }}</textarea>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="tax_mode" class="block text-sm font-medium text-slate-600">Tax Mode</label>
                    <select id="tax_mode" name="tax_mode"
                            class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                        <option value="non_gst" @selected(old('tax_mode', $company->tax_mode) === 'non_gst')>Non-GST (Estimate / Bill of Supply)</option>
                        <option value="gst" @selected(old('tax_mode', $company->tax_mode) === 'gst')>GST Invoice</option>
                    </select>
                </div>
                <div>
                    <label for="gstin" class="block text-sm font-medium text-slate-600">GSTIN (Optional)</label>
                    <input id="gstin" name="gstin" type="text" value="{{ old('gstin', $company->gstin) }}"
                           class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="currency" class="block text-sm font-medium text-slate-600">Currency</label>
                    <select id="currency" name="currency"
                            class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                        @foreach (['INR', 'USD', 'AED', 'GBP'] as $currency)
                            <option value="{{ $currency }}" @selected(old('currency', $company->currency) === $currency)>{{ $currency }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="invoice_prefix" class="block text-sm font-medium text-slate-600">Invoice Prefix</label>
                    <input id="invoice_prefix" name="invoice_prefix" type="text" value="{{ old('invoice_prefix', $company->invoice_prefix) }}" required
                           class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-mono uppercase text-slate-900">
                </div>
                <div>
                    <label for="timezone" class="block text-sm font-medium text-slate-600">Timezone</label>
                    <input id="timezone" name="timezone" type="text" value="{{ old('timezone', $company->timezone) }}" required
                           class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                </div>
            </div>

            <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-slate-900 shadow-xs hover:bg-blue-700">
                Save Changes
            </button>
        </form>
    </div>
@endsection
