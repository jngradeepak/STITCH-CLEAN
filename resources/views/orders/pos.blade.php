@extends('layouts.app')

@section('title', __('Counter POS — Book Order'))

@section('content')
    @php
        $currency = $company->currency ?: 'INR';
        $isGst = $company->taxEnabled();
        $taxLabel = $company->taxLabel();
        $defaultTaxRate = $company->defaultTaxRate();
        $defaultCustomerId = old('customer_id', $selectedCustomer?->id);
        $oldPaymentMode = old('payment_mode', 'cash');
        $oldIsUrgent = (bool) old('is_urgent', false);

        $servicesPayload = $services->map(fn ($s) => [
            'id' => $s->id,
            'name' => $s->name,
            'category_id' => $s->category_id,
            'category_name' => $s->category?->name ?? 'General',
            'service_type' => $s->category?->service_type ?? 'tailoring',
            'base_price' => (float) $s->base_price,
            'urgent_price' => (float) $s->urgent_price,
            'turnaround_days' => (int) ($s->turnaround_days ?? 3),
        ])->values();

        $customersPayload = $customers->map(fn ($c) => [
            'id' => $c->id,
            'name' => $c->name,
            'phone' => $c->phone,
            'alternate_phone' => $c->alternate_phone,
            'total_orders' => (int) ($c->orders_count ?? $c->total_orders ?? 0),
            'notes' => $c->notes,
            'profile_url' => route('customers.show', $c),
            'measurements_count' => $c->measurements->count(),
        ])->values();

        $customerMeasurementsPayload = $customers->mapWithKeys(fn ($c) => [
            $c->id => $c->measurements->map(fn ($m) => [
                'id' => $m->id,
                'label' => ($m->template?->garment_name ?? 'Garment') . ' — ' . $m->profile_label,
                'unit' => $m->unit ?? 'in',
                'values' => $m->measurements_json ?? [],
                'notes' => $m->notes,
            ])->values(),
        ]);

        $oldItemsPayload = old('items');
        if (is_array($oldItemsPayload)) {
            $oldItemsPayload = array_values($oldItemsPayload);
        } else {
            $oldItemsPayload = null;
        }
    @endphp

    {{-- Page Header --}}
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-5">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('Counter POS') }}</h1>
                <span class="rounded-full border border-blue-200 bg-blue-50 px-2.5 py-0.5 text-xs font-semibold text-blue-700">
                    {{ __('New Order') }}
                </span>
                <span id="header-urgent-badge"
                      class="{{ $oldIsUrgent ? 'inline-flex' : 'hidden' }} items-center gap-1 rounded-full border border-amber-300 bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700">
                    {{ __('Express Rates Active') }}
                </span>
                @if ($branches->count() === 1 && $branches->first())
                    <span class="rounded-full border border-slate-200 bg-white px-2.5 py-0.5 text-xs text-slate-600">
                        {{ __('Branch:') }} {{ $branches->first()->name }}
                    </span>
                @endif
            </div>
            <p class="mt-1 text-sm text-slate-600">
                {{ __('Fast mixed booking for Tailoring, Alteration & Dry Cleaning with instant tag generation.') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <div class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-600 shadow-xs">
                <span id="header-item-count" class="font-mono font-semibold text-slate-900">1</span> {{ __('item(s)') }} •
                <span id="header-piece-count" class="font-mono font-semibold text-blue-700">1</span> {{ __('pc(s)') }}
            </div>
            <button type="button" id="reset-pos-btn"
                    class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-medium text-slate-700 transition hover:bg-slate-100">
                {{ __('Reset Form') }}
            </button>
            <a href="{{ route('orders.index') }}"
               class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-medium text-slate-700 transition hover:bg-slate-100">
                {{ __('All Orders') }}
            </a>
        </div>
    </div>

    <form id="pos-order-form" method="POST" action="{{ route('pos.store') }}" enctype="multipart/form-data"
          class="mt-6 space-y-6">
        @csrf

        @if ($branches->count() <= 1 && $activeBranchId)
            <input type="hidden" name="branch_id" value="{{ $activeBranchId }}">
        @endif

        {{-- Step 1: Customer & Order Schedule --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-2.5">
                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-blue-50 font-mono text-xs font-bold text-blue-700 ring-1 ring-blue-200">
                            1
                        </span>
                        <h2 class="text-base font-semibold text-slate-900">Customer &amp; Schedule</h2>
                    </div>
                </div>

                {{-- Customer Selector Panel --}}
                <div id="existing-customer-panel" class="mt-4 space-y-3">
                    <div>
                        <label id="customer-select-label" for="customer-select-trigger" class="block text-xs font-medium text-slate-600">
                            Select Customer <span class="text-rose-600">*</span>
                        </label>

                        <div id="customer-combobox" class="relative mt-1.5">
                            <select id="customer_id" name="customer_id" required tabindex="-1" aria-hidden="true"
                                    class="pointer-events-none absolute bottom-0 left-0 h-px w-full opacity-0">
                                <option value="">-- Choose Customer --</option>
                                @foreach ($customers as $c)
                                    <option value="{{ $c->id }}" @selected((string) $defaultCustomerId === (string) $c->id)>
                                        {{ $c->name }} — {{ $c->phone }}
                                    </option>
                                @endforeach
                            </select>

                            <div class="flex items-stretch">
                                <div class="relative min-w-0 flex-1">
                                    <button type="button" id="customer-select-trigger"
                                            aria-haspopup="listbox" aria-expanded="false" aria-labelledby="customer-select-label"
                                            class="flex h-full w-full items-center justify-between gap-2 rounded-l-lg border @error('customer_id') border-rose-500 @else border-slate-300 @enderror bg-white py-2 pr-14 pl-3.5 text-left text-sm text-slate-900 transition focus:z-10 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                                        <span id="customer-select-display" class="truncate text-slate-500">
                                            -- Choose Customer --
                                        </span>
                                    </button>

                                    <div class="pointer-events-none absolute inset-y-0 right-2.5 flex items-center gap-1">
                                        <button type="button" id="customer-clear-btn" title="Clear selected customer"
                                                class="pointer-events-auto hidden rounded px-1.5 py-0.5 text-xs font-medium text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                                            &times;
                                        </button>
                                        <svg id="customer-select-chevron" class="h-4 w-4 text-slate-400 transition-transform" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                                        </svg>
                                    </div>
                                </div>

                                <button type="button" id="open-new-customer-modal-btn"
                                        title="Create New Customer"
                                        class="inline-flex shrink-0 items-center gap-1.5 rounded-r-lg border border-l-0 border-blue-950 bg-blue-950 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-blue-900 focus:z-10 focus:ring-2 focus:ring-blue-500 focus:outline-none">
                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z" />
                                    </svg>
                                    <span class="hidden sm:inline">New Customer</span>
                                </button>
                            </div>

                            <div id="customer-dropdown"
                                 class="hidden absolute left-0 right-0 z-30 mt-1.5 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg ring-1 ring-slate-900/5">
                                <div class="border-b border-slate-100 bg-slate-50/80 p-2">
                                    <div class="relative">
                                        <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" />
                                        </svg>
                                        <input id="customer_dropdown_search" type="text" autocomplete="off"
                                               placeholder="Search by name or mobile..."
                                               class="w-full rounded-lg border border-slate-300 bg-white py-2 pr-14 pl-9 text-sm text-slate-900 placeholder-slate-400 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                                        <button type="button" id="clear-customer-search"
                                                class="hidden absolute inset-y-0 right-2.5 items-center text-xs font-medium text-slate-500 hover:text-slate-900">
                                            Clear
                                        </button>
                                    </div>
                                    <p id="customer-search-status" class="mt-1 hidden px-1 text-[11px] text-slate-500"></p>
                                </div>

                                <ul id="customer-options-list" role="listbox" aria-labelledby="customer-select-label"
                                    class="max-h-64 divide-y divide-slate-100 overflow-y-auto py-1 text-sm">
                                </ul>
                            </div>
                        </div>

                        @error('customer_id')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Selected Customer Context Card --}}
                    <div id="selected-customer-card"
                         class="hidden rounded-xl border border-blue-200 bg-blue-50/70 px-4 py-3 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <span id="sc-name" class="text-sm font-semibold text-slate-900"></span>
                                <span id="sc-phone" class="rounded bg-white px-2 py-0.5 font-mono text-slate-700 ring-1 ring-slate-200"></span>
                                <span id="sc-orders" class="rounded-full bg-blue-950/10 px-2.5 py-0.5 font-medium text-blue-700"></span>
                                <span id="sc-measurements" class="rounded-full bg-white px-2.5 py-0.5 text-slate-700 ring-1 ring-slate-200"></span>
                            </div>
                            <a id="sc-profile-link" href="#" target="_blank"
                               class="font-semibold text-blue-600 hover:underline">
                                View Measurement Book &rarr;
                            </a>
                        </div>
                        <p id="sc-notes" class="mt-1.5 hidden text-amber-700"></p>
                    </div>
                </div>

                {{-- Order Dates, Branch & Express Toggle --}}
                <div class="mt-5 grid gap-4 border-t border-slate-100 pt-4 sm:grid-cols-2 lg:grid-cols-4">
                    @if ($branches->count() > 1)
                        <div>
                            <label for="branch_id" class="block text-xs font-medium text-slate-600">Branch</label>
                            <select id="branch_id" name="branch_id"
                                    class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}" @selected((string) old('branch_id', $activeBranchId) === (string) $branch->id)>
                                        {{ $branch->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <label for="order_date" class="block text-xs font-medium text-slate-600">Order Date</label>
                        <input id="order_date" name="order_date" type="date"
                               value="{{ old('order_date', now()->toDateString()) }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                    </div>

                    <div>
                        <label for="trial_date" class="block text-xs font-medium text-slate-600">
                            Trial Date <span class="text-slate-400">(Optional)</span>
                        </label>
                        <input id="trial_date" name="trial_date" type="date"
                               value="{{ old('trial_date') }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                    </div>

                    <div class="{{ $branches->count() <= 1 ? 'sm:col-span-2 lg:col-span-2' : '' }}">
                        <div class="flex items-center justify-between">
                            <label for="delivery_date" class="block text-xs font-medium text-slate-600">Delivery Date</label>
                            <div class="flex gap-1">
                                @foreach ([0 => 'Today', 2 => '+2d', 4 => '+4d', 7 => '+7d'] as $days => $label)
                                    <button type="button" data-delivery-days="{{ $days }}"
                                            class="delivery-preset rounded bg-blue-50 px-1.5 py-0.5 text-[10px] font-medium text-blue-700 hover:bg-blue-100">
                                        {{ $label }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                        <input id="delivery_date" name="delivery_date" type="date"
                               value="{{ old('delivery_date', now()->addDays(4)->toDateString()) }}"
                               class="mt-1.5 w-full rounded-lg border @error('delivery_date') border-rose-500 @else border-slate-300 @enderror bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                        @error('delivery_date')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Express / Urgent Toggle Strip --}}
                <div class="mt-4">
                    <label for="is_urgent"
                           class="flex cursor-pointer items-center justify-between gap-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 transition hover:border-blue-300">
                        <div class="flex items-center gap-3">
                            <input id="is_urgent" type="checkbox" name="is_urgent" value="1" @checked($oldIsUrgent)
                                   class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-600">
                            <div>
                                <div class="text-sm font-semibold text-slate-900">Urgent / Express Priority Order</div>
                                <div class="text-xs text-slate-500">Automatically switches catalog items to express pricing</div>
                            </div>
                        </div>
                        <span id="urgent-status-pill"
                              class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $oldIsUrgent ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-600' }}">
                            {{ $oldIsUrgent ? 'EXPRESS ON' : 'STANDARD' }}
                        </span>
                    </label>
                </div>
            </section>

            {{-- Step 2: Garments & Services --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-2.5">
                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-blue-50 font-mono text-xs font-bold text-blue-700 ring-1 ring-blue-200">
                            2
                        </span>
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">Garments &amp; Services</h2>
                            <p class="text-xs text-slate-500">Select a service in the table or add a custom garment row.</p>
                        </div>
                    </div>

                    <button type="button" id="add-item-btn"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-3.5 py-2 text-xs font-semibold text-blue-700 transition hover:bg-blue-100">
                        + Custom / Blank Item
                    </button>
                </div>

                @error('items')
                    <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">
                        {{ $message }}
                    </div>
                @enderror

                {{-- Items Table (Full Width) --}}
                <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200 bg-white">
                    <table id="items-table" class="w-full min-w-[780px] text-left text-xs">
                        <thead class="border-b border-slate-200 bg-blue-50/70 text-[11px] uppercase tracking-wider text-blue-900">
                            <tr>
                                <th class="w-14 px-3 py-2.5 text-center">#</th>
                                <th class="min-w-[340px] px-3 py-2.5">Service, Garment &amp; Measurement</th>
                                <th class="w-28 px-2 py-2.5 text-center">Qty</th>
                                <th class="w-28 px-2 py-2.5">Rate ({{ $currency }})</th>
                                <th class="w-24 px-2 py-2.5">Add-on</th>
                                <th class="w-32 px-3 py-2.5 text-right whitespace-nowrap">Total</th>
                                <th class="w-36 px-3 py-2.5 text-right whitespace-nowrap">Action</th>
                            </tr>
                        </thead>
                        {{-- Dynamic <tbody data-item-row> rows injected here by JS --}}
                        <tfoot class="border-t border-slate-200 bg-slate-50 text-xs">
                            <tr>
                                <td colspan="2" class="px-3 py-2.5">
                                    <button type="button" id="add-table-row-btn"
                                            class="inline-flex items-center gap-1 rounded-md border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700 transition hover:bg-blue-100">
                                        + Add Row
                                    </button>
                                </td>
                                <td class="whitespace-nowrap px-2 py-2.5 text-center font-mono font-semibold text-slate-700">
                                    <span id="table-total-pieces">1</span> pcs
                                </td>
                                <td colspan="2" class="whitespace-nowrap px-2 py-2.5 text-right text-slate-500">Table Subtotal</td>
                                <td class="whitespace-nowrap px-3 py-2.5 text-right font-mono font-bold text-blue-700">
                                    {{ $currency }} <span id="table-subtotal">0.00</span>
                                </td>
                                <td class="px-3 py-2.5"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

        {{-- Step 3: Full-Width Billing & Payment Section Below Table --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-blue-50 font-mono text-xs font-bold text-blue-700 ring-1 ring-blue-200">
                        3
                    </span>
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Billing &amp; Payment</h2>
                        <p class="text-xs text-slate-500">Set discount, payment mode, advance received &amp; rack location.</p>
                    </div>
                </div>
                <span class="rounded bg-blue-50 px-2.5 py-0.5 font-mono text-xs font-semibold text-blue-700">
                    {{ $currency }}
                </span>
            </div>

            <div class="mt-5 grid gap-6 lg:grid-cols-12 lg:items-start">
                {{-- Left: Payment Controls & Fields --}}
                <div class="space-y-4 lg:col-span-7">
                    {{-- Payment Mode, Transaction Reference & Rack --}}
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="payment_mode" class="block text-xs font-medium text-slate-600">
                                Payment Mode
                            </label>
                            <select id="payment_mode" name="payment_mode"
                                    class="mt-1.5 w-full rounded-lg border @error('payment_mode') border-rose-500 @else border-slate-300 @enderror bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                                @foreach (['cash' => 'Cash', 'upi' => 'UPI / QR', 'card' => 'Card', 'bank' => 'Bank'] as $modeVal => $modeLabel)
                                    <option value="{{ $modeVal }}" @selected($oldPaymentMode === $modeVal)>
                                        {{ $modeLabel }}
                                    </option>
                                @endforeach
                            </select>
                            @error('payment_mode')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="transaction_ref" class="block text-xs font-medium text-slate-600">
                                Txn / UTR Ref
                            </label>
                            <input id="transaction_ref" name="transaction_ref" type="text"
                                   value="{{ old('transaction_ref') }}"
                                   placeholder="Optional ref #"
                                   class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 font-mono text-sm text-slate-900 placeholder-slate-400 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                        </div>
                        <div>
                            <label for="rack_location" class="block text-xs font-medium text-slate-600">
                                Rack / Bin
                            </label>
                            <input id="rack_location" name="rack_location" type="text"
                                   value="{{ old('rack_location') }}"
                                   placeholder="e.g., R-12"
                                   class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 font-mono text-sm text-slate-900 placeholder-slate-400 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                        </div>
                    </div>

                    {{-- Discount & Advance Paid --}}
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="discount" class="block text-xs font-medium text-slate-600">
                                Discount ({{ $currency }})
                            </label>
                            <input id="discount" name="discount" type="number" step="0.01" min="0"
                                   value="{{ old('discount', 0) }}"
                                   class="mt-1.5 w-full rounded-lg border @error('discount') border-rose-500 @else border-slate-300 @enderror bg-white px-3.5 py-2 font-mono text-sm text-slate-900 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                            @error('discount')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <div class="flex items-center justify-between">
                                <label for="advance_amount" class="text-xs font-medium text-slate-600">
                                    Advance Paid ({{ $currency }})
                                </label>
                                <div class="flex gap-1">
                                    <button type="button" data-pay-ratio="0"
                                            class="pay-preset rounded bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-700 hover:bg-slate-200">
                                        0%
                                    </button>
                                    <button type="button" data-pay-ratio="0.5"
                                            class="pay-preset rounded bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-700 hover:bg-slate-200">
                                        50%
                                    </button>
                                    <button type="button" data-pay-ratio="1"
                                            class="pay-preset rounded bg-blue-50 px-2 py-0.5 text-[10px] font-semibold text-blue-700 hover:bg-blue-100">
                                        Full
                                    </button>
                                </div>
                            </div>
                            <input id="advance_amount" name="advance_amount" type="number" step="0.01" min="0"
                                   value="{{ old('advance_amount', 0) }}"
                                   class="mt-1.5 w-full rounded-lg border @error('advance_amount') border-rose-500 @else border-slate-300 @enderror bg-white px-3.5 py-2 font-mono text-sm text-slate-900 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                            @error('advance_amount')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    @if ($isGst)
                        <div class="space-y-2.5 rounded-xl border border-blue-100 bg-blue-50/40 p-3.5">
                            <div class="flex items-center justify-between gap-2">
                                <label for="tax_rate" class="text-xs font-medium text-slate-600">{{ $taxLabel }} %</label>
                                <div class="flex gap-1">
                                    @foreach ([0, 5, 12, 18, 20] as $rate)
                                        <button type="button" data-gst-preset="{{ $rate }}"
                                                class="gst-preset rounded bg-white px-2 py-0.5 font-mono text-[11px] text-blue-700 ring-1 ring-blue-200 hover:bg-blue-100">
                                            {{ $rate }}%
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                            <input id="tax_rate" name="tax_rate" type="number" step="0.01" min="0" max="50"
                                   value="{{ old('tax_rate', $defaultTaxRate) }}"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-mono text-sm text-slate-900 focus:border-blue-950 focus:outline-none">
                            <div class="flex justify-between text-xs text-slate-500">
                                <span>Taxable: <span id="summary-taxable" class="font-mono text-slate-800">0.00</span></span>
                                <span>{{ $taxLabel }}: <span id="summary-tax" class="font-mono text-slate-800">+0.00</span></span>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Right: Bill Totals & Checkout Action --}}
                <div class="lg:col-span-5">
                    <div class="space-y-3.5 rounded-xl border border-slate-200 bg-slate-50/70 p-4 sm:p-5">
                        <div class="flex items-center justify-between text-sm text-slate-600">
                            <span>Subtotal (<span id="summary-pieces-inline" class="font-mono">1</span> pcs)</span>
                            <span class="font-mono font-semibold text-slate-900">
                                {{ $currency }} <span id="summary-subtotal">0.00</span>
                            </span>
                        </div>

                        <div class="flex items-center justify-between border-t border-slate-200 pt-3.5">
                            <span class="text-base font-bold text-slate-900">Grand Total</span>
                            <span class="font-mono text-xl font-bold text-blue-700">
                                {{ $currency }} <span id="summary-total">0.00</span>
                            </span>
                        </div>

                        {{-- Balance Due Banner --}}
                        <div id="balance-card"
                             class="flex items-center justify-between rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm">
                            <span id="balance-label" class="font-medium text-amber-800">Balance Due</span>
                            <span class="font-mono text-base font-bold text-amber-700">
                                {{ $currency }} <span id="summary-balance">0.00</span>
                            </span>
                        </div>

                        <button type="submit" id="submit-pos-btn"
                                class="flex w-full items-center justify-center gap-2 rounded-xl bg-blue-950 px-4 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-blue-900 disabled:cursor-not-allowed disabled:opacity-60">
                            <span id="submit-btn-text">Book Order &amp; Generate Tags</span>
                        </button>

                        <p class="text-center text-[11px] text-slate-500">
                            Generates order invoice, garment QR/barcode tags &amp; WhatsApp receipt.
                        </p>
                    </div>
                </div>
            </div>
        </section>
    </form>

    {{-- Create Customer Popup Modal --}}
    <div id="pos-customer-modal"
         class="hidden fixed inset-0 z-50 items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]"
         role="dialog" aria-modal="true" aria-labelledby="pos-customer-modal-title">
        <div class="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                <div>
                    <h2 id="pos-customer-modal-title" class="text-lg font-bold text-slate-900">New Customer</h2>
                    <p class="text-xs text-slate-500">Create a customer profile and auto-select it for this order.</p>
                </div>
                <button type="button" data-close-pos-customer-modal
                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                        aria-label="Close modal">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form id="pos-customer-modal-form" method="POST" action="{{ route('customers.store') }}" class="space-y-4 p-6">
                @csrf
                <div id="pos-customer-modal-errors" class="hidden rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700"></div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="modal_customer_name" class="block text-sm font-medium text-slate-600">
                            Customer Name <span class="text-rose-600">*</span>
                        </label>
                        <input id="modal_customer_name" name="name" type="text" required
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                    </div>
                    <div>
                        <label for="modal_customer_phone" class="block text-sm font-medium text-slate-600">
                            Mobile Number <span class="text-rose-600">*</span>
                        </label>
                        <input id="modal_customer_phone" name="phone" type="tel" required
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 font-mono text-sm text-slate-900 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="modal_customer_alternate_phone" class="block text-sm font-medium text-slate-600">
                            Alternate Mobile (Optional)
                        </label>
                        <input id="modal_customer_alternate_phone" name="alternate_phone" type="tel"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 font-mono text-sm text-slate-900 placeholder-slate-400 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                    </div>
                    <div>
                        <label for="modal_customer_email" class="block text-sm font-medium text-slate-600">
                            Email (Optional)
                        </label>
                        <input id="modal_customer_email" name="email" type="email"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label for="modal_customer_address" class="block text-sm font-medium text-slate-600">
                        Address (Optional)
                    </label>
                    <textarea id="modal_customer_address" name="address" rows="2"
                              class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none"></textarea>
                </div>

                <div>
                    <label for="modal_customer_notes" class="block text-sm font-medium text-slate-600">
                        Customer Preference Notes
                    </label>
                    <textarea id="modal_customer_notes" name="notes" rows="2"
                              class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2.5 border-t border-slate-100 pt-4">
                    <button type="button" data-close-pos-customer-modal
                            class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Cancel
                    </button>
                    <button type="submit" id="pos-customer-modal-submit"
                            class="rounded-lg bg-blue-950 px-5 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-blue-900 disabled:cursor-not-allowed disabled:opacity-60">
                        Create Customer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const services = @json($servicesPayload);
            const customers = @json($customersPayload);
            const customerMeasurements = @json($customerMeasurementsPayload);
            const oldItems = @json($oldItemsPayload);
            const isGst = @json($isGst);
            const currency = @json($currency);

            const form = document.getElementById('pos-order-form');
            const itemsTable = document.getElementById('items-table');
            const itemsTableFoot = itemsTable.querySelector('tfoot');
            const customerSelect = document.getElementById('customer_id');
            const customerCombobox = document.getElementById('customer-combobox');
            const customerSelectTrigger = document.getElementById('customer-select-trigger');
            const customerSelectDisplay = document.getElementById('customer-select-display');
            const customerClearBtn = document.getElementById('customer-clear-btn');
            const customerSelectChevron = document.getElementById('customer-select-chevron');
            const customerDropdown = document.getElementById('customer-dropdown');
            const customerSearch = document.getElementById('customer_dropdown_search');
            const clearCustomerSearch = document.getElementById('clear-customer-search');
            const customerSearchStatus = document.getElementById('customer-search-status');
            const customerOptionsList = document.getElementById('customer-options-list');
            const openNewCustomerModalBtn = document.getElementById('open-new-customer-modal-btn');
            const customerModal = document.getElementById('pos-customer-modal');
            const customerModalForm = document.getElementById('pos-customer-modal-form');
            const customerModalErrors = document.getElementById('pos-customer-modal-errors');
            const customerModalSubmit = document.getElementById('pos-customer-modal-submit');
            const modalNameInput = document.getElementById('modal_customer_name');
            const modalPhoneInput = document.getElementById('modal_customer_phone');
            const selectedCustomerCard = document.getElementById('selected-customer-card');
            const deliveryDateInput = document.getElementById('delivery_date');
            const urgentCheckbox = document.getElementById('is_urgent');
            const headerUrgentBadge = document.getElementById('header-urgent-badge');
            const urgentStatusPill = document.getElementById('urgent-status-pill');
            const discountInput = document.getElementById('discount');
            const taxRateInput = document.getElementById('tax_rate');
            const advanceInput = document.getElementById('advance_amount');
            const submitBtn = document.getElementById('submit-pos-btn');
            const submitBtnText = document.getElementById('submit-btn-text');

            let itemIdx = 0;
            let currentTotal = 0;

            const serviceTypeLabels = {
                tailoring: 'Tailoring',
                dry_clean: 'Dry Clean',
                alteration: 'Alteration',
            };

            const serviceTypeBadges = {
                tailoring: 'bg-blue-50 text-blue-700 border-blue-200',
                dry_clean: 'bg-sky-50 text-sky-700 border-sky-200',
                alteration: 'bg-indigo-50 text-indigo-700 border-indigo-200',
            };

            function escapeHtml(value) {
                return String(value ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            const servicesByCategory = services.reduce((acc, s) => {
                const cat = s.category_name || 'General';
                if (!acc[cat]) {
                    acc[cat] = [];
                }
                acc[cat].push(s);
                return acc;
            }, {});

            function buildServiceOptionsHtml(selectedServiceId) {
                let html = '<option value="">Custom / Ad-hoc Item</option>';
                Object.keys(servicesByCategory).forEach((catName) => {
                    html += `<optgroup label="${escapeHtml(catName)}">`;
                    servicesByCategory[catName].forEach((s) => {
                        const isSelected = String(selectedServiceId ?? '') === String(s.id) ? 'selected' : '';
                        const price = urgentCheckbox.checked ? s.urgent_price : s.base_price;
                        html += `<option value="${s.id}" data-type="${escapeHtml(s.service_type)}" data-base="${s.base_price}" data-urgent="${s.urgent_price}" data-name="${escapeHtml(s.name)}" ${isSelected}>${escapeHtml(s.name)} (${escapeHtml(currency)} ${Number(price).toFixed(0)})</option>`;
                    });
                    html += '</optgroup>';
                });
                return html;
            }

            let isCustomerDropdownOpen = false;
            let highlightedCustomerIdx = -1;
            let filteredCustomers = [];

            function openNewCustomerModal(prefillTerm = '') {
                closeCustomerDropdown();
                customerModalForm.reset();
                customerModalErrors.innerHTML = '';
                customerModalErrors.classList.add('hidden');
                const trimmed = (prefillTerm || '').trim();
                if (trimmed) {
                    if (/^[\d\s+\-]+$/.test(trimmed)) {
                        modalPhoneInput.value = trimmed;
                    } else {
                        modalNameInput.value = trimmed;
                    }
                }
                customerModal.classList.remove('hidden');
                customerModal.classList.add('flex');
                requestAnimationFrame(() => modalNameInput.focus());
            }

            function closeNewCustomerModal() {
                customerModal.classList.add('hidden');
                customerModal.classList.remove('flex');
            }

            function syncCustomerTriggerDisplay() {
                const cid = customerSelect.value;
                const customer = customers.find((c) => String(c.id) === String(cid));
                if (customer) {
                    customerSelectDisplay.textContent = `${customer.name} — ${customer.phone}`;
                    customerSelectDisplay.classList.remove('text-slate-500');
                    customerSelectDisplay.classList.add('font-medium', 'text-slate-900');
                    customerClearBtn.classList.remove('hidden');
                    customerSelectTrigger.classList.remove('border-rose-500');
                } else {
                    customerSelectDisplay.textContent = '-- Choose Customer --';
                    customerSelectDisplay.classList.add('text-slate-500');
                    customerSelectDisplay.classList.remove('font-medium', 'text-slate-900');
                    customerClearBtn.classList.add('hidden');
                }
            }

            function updateSelectedCustomerCard() {
                const cid = customerSelect.value;
                const customer = customers.find((c) => String(c.id) === String(cid));
                if (!customer) {
                    selectedCustomerCard.classList.add('hidden');
                    return;
                }
                document.getElementById('sc-name').textContent = customer.name;
                document.getElementById('sc-phone').textContent = customer.phone;
                document.getElementById('sc-orders').textContent = `${customer.total_orders} order${customer.total_orders === 1 ? '' : 's'}`;
                document.getElementById('sc-measurements').textContent = `${customer.measurements_count} measurement${customer.measurements_count === 1 ? '' : 's'}`;
                document.getElementById('sc-profile-link').href = customer.profile_url;
                const notesEl = document.getElementById('sc-notes');
                if (customer.notes) {
                    notesEl.textContent = `Customer Note: ${customer.notes}`;
                    notesEl.classList.remove('hidden');
                } else {
                    notesEl.classList.add('hidden');
                }
                selectedCustomerCard.classList.remove('hidden');
            }

            function getFilteredCustomers() {
                const term = (customerSearch.value || '').trim().toLowerCase();
                if (!term) {
                    return customers;
                }
                return customers.filter((c) => {
                    const haystack = `${c.name || ''} ${c.phone || ''} ${c.alternate_phone || ''}`.toLowerCase();
                    return haystack.includes(term);
                });
            }

            function renderCustomerOptions(preserveHighlight = false) {
                const term = (customerSearch.value || '').trim();
                clearCustomerSearch.classList.toggle('hidden', term.length === 0);
                clearCustomerSearch.classList.toggle('flex', term.length > 0);

                filteredCustomers = getFilteredCustomers();
                const currentVal = String(customerSelect.value || '');

                if (!preserveHighlight) {
                    const selectedIdx = filteredCustomers.findIndex((c) => String(c.id) === currentVal);
                    highlightedCustomerIdx = selectedIdx >= 0 ? selectedIdx : (filteredCustomers.length > 0 ? 0 : -1);
                } else if (highlightedCustomerIdx >= filteredCustomers.length) {
                    highlightedCustomerIdx = filteredCustomers.length - 1;
                }

                if (filteredCustomers.length === 0) {
                    customerOptionsList.innerHTML = `
                        <li class="px-3.5 py-4 text-center text-xs text-slate-500">
                            <p>No matching customers found${term ? ` for "${escapeHtml(term)}"` : ''}.</p>
                            <button type="button" data-open-create-customer
                                    class="mt-2 inline-flex items-center rounded-md border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700 hover:bg-blue-100">
                                + Create New Customer
                            </button>
                        </li>
                    `;
                    customerOptionsList.querySelector('[data-open-create-customer]')?.addEventListener('click', () => {
                        openNewCustomerModal(term);
                    });
                    return;
                }

                customerOptionsList.innerHTML = filteredCustomers.map((c, idx) => {
                    const isSelected = String(c.id) === currentVal;
                    const isHighlighted = idx === highlightedCustomerIdx;
                    const rowClass = isHighlighted
                        ? 'bg-blue-50 text-blue-900'
                        : (isSelected ? 'bg-slate-50 text-slate-900' : 'text-slate-700 hover:bg-slate-50');
                    const altPhoneHtml = c.alternate_phone
                        ? `<span class="text-[11px] text-slate-400"> / ${escapeHtml(c.alternate_phone)}</span>`
                        : '';
                    const checkHtml = isSelected
                        ? '<span class="rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-blue-700">Selected</span>'
                        : '';

                    return `
                        <li role="option"
                            aria-selected="${isSelected ? 'true' : 'false'}"
                            data-customer-option="${c.id}"
                            data-option-index="${idx}"
                            class="flex cursor-pointer items-center justify-between gap-3 px-3.5 py-2.5 transition ${rowClass}">
                            <div class="min-w-0">
                                <div class="truncate font-medium text-slate-900">${escapeHtml(c.name)}</div>
                                <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-slate-500">
                                    <span class="font-mono">${escapeHtml(c.phone)}</span>${altPhoneHtml}
                                    <span>&bull;</span>
                                    <span>${c.total_orders} order${c.total_orders === 1 ? '' : 's'}</span>
                                </div>
                            </div>
                            <div class="shrink-0">${checkHtml}</div>
                        </li>
                    `;
                }).join('');

                customerOptionsList.querySelectorAll('[data-customer-option]').forEach((li) => {
                    li.addEventListener('click', () => {
                        selectCustomerById(li.dataset.customerOption);
                    });
                });
            }

            function scrollHighlightedOptionIntoView() {
                if (highlightedCustomerIdx < 0) {
                    return;
                }
                const target = customerOptionsList.querySelector(`[data-option-index="${highlightedCustomerIdx}"]`);
                target?.scrollIntoView({ block: 'nearest' });
            }

            function openCustomerDropdown() {
                if (isCustomerDropdownOpen) {
                    return;
                }
                isCustomerDropdownOpen = true;
                customerDropdown.classList.remove('hidden');
                customerSelectTrigger.setAttribute('aria-expanded', 'true');
                customerSelectChevron.classList.add('rotate-180');
                renderCustomerOptions(false);
                requestAnimationFrame(() => {
                    customerSearch.focus();
                    customerSearch.select();
                    scrollHighlightedOptionIntoView();
                });
            }

            function closeCustomerDropdown(restoreFocus = false) {
                if (!isCustomerDropdownOpen) {
                    return;
                }
                isCustomerDropdownOpen = false;
                customerDropdown.classList.add('hidden');
                customerSelectTrigger.setAttribute('aria-expanded', 'false');
                customerSelectChevron.classList.remove('rotate-180');
                customerSearchStatus.classList.add('hidden');
                if (restoreFocus) {
                    customerSelectTrigger.focus();
                }
            }

            function selectCustomerById(id) {
                customerSelect.value = id ? String(id) : '';
                syncCustomerTriggerDisplay();
                updateSelectedCustomerCard();
                refreshAllMeasurementSelects();
                closeCustomerDropdown(true);
            }

            function measurementOptionsHtml(selectedMeasurementId) {
                const cid = customerSelect.value;
                const list = customerMeasurements[cid] || [];
                let html = '<option value="">No Saved Measurement</option>';
                list.forEach((m) => {
                    const sel = String(selectedMeasurementId ?? '') === String(m.id) ? 'selected' : '';
                    html += `<option value="${m.id}" ${sel}>${escapeHtml(m.label)}</option>`;
                });
                return html;
            }

            function renderMeasurementPreview(row) {
                const cid = customerSelect.value;
                const mid = row.querySelector('[data-measurement]').value;
                const previewEl = row.querySelector('[data-measurement-preview]');
                if (!cid || !mid) {
                    previewEl.innerHTML = '';
                    previewEl.classList.add('hidden');
                    return;
                }
                const list = customerMeasurements[cid] || [];
                const profile = list.find((m) => String(m.id) === String(mid));
                if (!profile || !profile.values || Object.keys(profile.values).length === 0) {
                    previewEl.innerHTML = '';
                    previewEl.classList.add('hidden');
                    return;
                }
                const unit = profile.unit || 'in';
                const chips = Object.entries(profile.values).map(([field, val]) =>
                    `<span class="rounded border border-blue-200 bg-white px-2 py-0.5 text-[11px] text-slate-700">${escapeHtml(field)}: <strong class="font-mono text-blue-800">${escapeHtml(val)} ${escapeHtml(unit)}</strong></span>`
                ).join('');
                previewEl.innerHTML = chips + (profile.notes ? `<span class="text-[11px] text-amber-700">Note: ${escapeHtml(profile.notes)}</span>` : '');
                previewEl.classList.remove('hidden');
            }

            function refreshAllMeasurementSelects() {
                itemsTable.querySelectorAll('[data-item-row]').forEach((row) => {
                    const sel = row.querySelector('[data-measurement]');
                    const prevVal = sel.value;
                    sel.innerHTML = measurementOptionsHtml(prevVal);
                    renderMeasurementPreview(row);
                });
            }

            function updateDetailsBadge(row) {
                const badge = row.querySelector('[data-details-badge]');
                if (!badge) {
                    return;
                }
                const hasColor = Boolean(row.querySelector('[data-color-brand]')?.value.trim());
                const hasStain = Boolean(row.querySelector('[data-stain-notes]')?.value.trim());
                const hasInstr = Boolean(row.querySelector('[data-instructions]')?.value.trim());
                const photoFiles = row.querySelector('[data-photos]')?.files?.length || 0;
                const count = (hasColor ? 1 : 0) + (hasStain ? 1 : 0) + (hasInstr ? 1 : 0) + (photoFiles > 0 ? 1 : 0);

                if (count > 0) {
                    badge.textContent = String(count);
                    badge.classList.remove('hidden');
                } else {
                    badge.classList.add('hidden');
                }
            }

            function recalculate() {
                let subtotal = 0;
                let totalPieces = 0;
                const rows = itemsTable.querySelectorAll('[data-item-row]');

                rows.forEach((row, position) => {
                    row.querySelector('[data-item-number]').textContent = String(position + 1);
                    const removeBtn = row.querySelector('[data-remove-row]');
                    if (removeBtn) {
                        removeBtn.disabled = rows.length <= 1;
                        removeBtn.classList.toggle('opacity-40', rows.length <= 1);
                        removeBtn.classList.toggle('cursor-not-allowed', rows.length <= 1);
                    }

                    const qty = Math.max(1, parseInt(row.querySelector('[data-qty]').value || '1', 10));
                    const unit = Math.max(0, parseFloat(row.querySelector('[data-unit]').value || '0'));
                    const addon = Math.max(0, parseFloat(row.querySelector('[data-addon]').value || '0'));
                    const lineTotal = (unit + addon) * qty;

                    row.querySelector('[data-line-total]').textContent = lineTotal.toFixed(2);
                    subtotal += lineTotal;
                    totalPieces += qty;
                });

                const discount = Math.min(subtotal, Math.max(0, parseFloat(discountInput.value || '0')));
                const taxable = Math.max(0, subtotal - discount);
                const taxRate = isGst && taxRateInput ? Math.max(0, parseFloat(taxRateInput.value || '0')) : 0;
                const tax = taxable * (taxRate / 100);
                const total = taxable + tax;
                currentTotal = total;

                const advance = Math.min(total, Math.max(0, parseFloat(advanceInput.value || '0')));
                const balance = Math.max(0, total - advance);

                document.getElementById('header-item-count').textContent = String(rows.length);
                document.getElementById('header-piece-count').textContent = String(totalPieces);
                document.getElementById('table-total-pieces').textContent = String(totalPieces);
                document.getElementById('table-subtotal').textContent = subtotal.toFixed(2);
                document.getElementById('summary-pieces-inline').textContent = String(totalPieces);
                document.getElementById('summary-subtotal').textContent = subtotal.toFixed(2);
                if (isGst) {
                    document.getElementById('summary-taxable').textContent = taxable.toFixed(2);
                    document.getElementById('summary-tax').textContent = `+${tax.toFixed(2)}`;
                }
                document.getElementById('summary-total').textContent = total.toFixed(2);
                document.getElementById('summary-balance').textContent = balance.toFixed(2);

                const balanceCard = document.getElementById('balance-card');
                const balanceLabel = document.getElementById('balance-label');
                const balanceAmountText = balanceCard.querySelector('span:last-child');
                if (total > 0 && balance <= 0.009) {
                    balanceCard.className = 'flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm';
                    balanceLabel.className = 'font-medium text-emerald-700';
                    balanceLabel.textContent = 'Paid in Full';
                    balanceAmountText.className = 'font-mono text-base font-bold text-emerald-700';
                } else {
                    balanceCard.className = 'flex items-center justify-between rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm';
                    balanceLabel.className = 'font-medium text-amber-800';
                    balanceLabel.textContent = 'Balance Due';
                    balanceAmountText.className = 'font-mono text-base font-bold text-amber-700';
                }
            }

            function addRow(initialData = null) {
                const idx = itemIdx++;
                const data = initialData || {};
                const existingCount = itemsTable.querySelectorAll('[data-item-row]').length;
                const defaultServiceId = data.service_id !== undefined
                    ? data.service_id
                    : (services.length > 0 && existingCount === 0 ? services[0].id : '');

                const matchedService = services.find((s) => String(s.id) === String(defaultServiceId));
                const initialType = data.service_type || matchedService?.service_type || 'tailoring';
                const initialQty = data.quantity || 1;
                const initialUnit = data.unit_price !== undefined && data.unit_price !== '' && data.unit_price !== null
                    ? data.unit_price
                    : (matchedService ? (urgentCheckbox.checked ? matchedService.urgent_price : matchedService.base_price) : 0);
                const initialAddon = data.addon_price ?? 0;
                const initialGarment = data.garment_name ?? (matchedService ? matchedService.name : '');
                const initialPhotoType = data.photo_type || 'stain_before';
                const startExpanded = Boolean(data.color_brand || data.stain_notes || data.instructions);

                const tbody = document.createElement('tbody');
                tbody.dataset.itemRow = '1';
                tbody.className = 'divide-y divide-slate-100 border-b border-slate-200 transition hover:bg-blue-50/20';
                tbody.innerHTML = `
                    <tr>
                        <td class="px-3 py-3 align-top text-center">
                            <div class="flex flex-col items-center gap-1 pt-1">
                                <span data-item-number class="inline-flex h-5 w-5 items-center justify-center rounded bg-blue-50 font-mono text-[11px] font-bold text-blue-800">1</span>
                                <span data-type-pill class="rounded border px-1 py-0 text-[9px] font-medium ${serviceTypeBadges[initialType] || 'bg-slate-100 text-slate-700 border-slate-200'}">
                                    ${escapeHtml(serviceTypeLabels[initialType] || initialType)}
                                </span>
                            </div>
                        </td>
                        <td class="px-3 py-2.5 align-top">
                            <div class="grid gap-1.5 sm:grid-cols-2">
                                <select name="items[${idx}][service_id]" data-service aria-label="Service"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 focus:border-blue-950 focus:outline-none">
                                    ${buildServiceOptionsHtml(defaultServiceId)}
                                </select>
                                <input name="items[${idx}][garment_name]" data-garment type="text"
                                       value="${escapeHtml(initialGarment)}"
                                       placeholder="Garment name *"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 placeholder-slate-400 focus:border-blue-950 focus:outline-none">
                            </div>
                            <div class="mt-1.5 grid gap-1.5 sm:grid-cols-2">
                                <select name="items[${idx}][service_type]" data-service-type aria-label="Work Type"
                                        class="w-full rounded-md border border-slate-200 bg-slate-50 px-2 py-1 text-[11px] text-slate-700 focus:border-blue-950 focus:outline-none">
                                    <option value="tailoring" ${initialType === 'tailoring' ? 'selected' : ''}>Work: Tailoring</option>
                                    <option value="dry_clean" ${initialType === 'dry_clean' ? 'selected' : ''}>Work: Dry Cleaning</option>
                                    <option value="alteration" ${initialType === 'alteration' ? 'selected' : ''}>Work: Alteration</option>
                                </select>
                                <select name="items[${idx}][customer_measurement_id]" data-measurement aria-label="Saved Measurement"
                                        class="w-full rounded-md border border-slate-200 bg-slate-50 px-2 py-1 text-[11px] text-slate-700 focus:border-blue-950 focus:outline-none">
                                    ${measurementOptionsHtml(data.customer_measurement_id)}
                                </select>
                            </div>
                        </td>
                        <td class="px-2 py-2.5 align-top">
                            <div class="flex items-center overflow-hidden rounded-lg border border-slate-300 bg-white">
                                <button type="button" data-qty-dec title="Decrease quantity"
                                        class="px-2.5 py-1.5 text-xs font-bold text-slate-600 hover:bg-blue-50 hover:text-blue-700">-</button>
                                <input name="items[${idx}][quantity]" data-qty type="number" min="1" max="500" value="${escapeHtml(initialQty)}" required
                                       class="w-full min-w-[2rem] bg-transparent py-1.5 text-center font-mono text-xs text-slate-900 [appearance:textfield] focus:outline-none [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
                                <button type="button" data-qty-inc title="Increase quantity"
                                        class="px-2.5 py-1.5 text-xs font-bold text-slate-600 hover:bg-blue-50 hover:text-blue-700">+</button>
                            </div>
                        </td>
                        <td class="px-2 py-2.5 align-top">
                            <input name="items[${idx}][unit_price]" data-unit type="number" step="0.01" min="0"
                                   value="${escapeHtml(initialUnit)}"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs text-slate-900 focus:border-blue-950 focus:outline-none">
                        </td>
                        <td class="px-2 py-2.5 align-top">
                            <input name="items[${idx}][addon_price]" data-addon type="number" step="0.01" min="0"
                                   value="${escapeHtml(initialAddon)}"
                                   class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs text-slate-900 focus:border-blue-950 focus:outline-none">
                        </td>
                        <td class="whitespace-nowrap px-3 py-3 align-top text-right">
                            <div class="pt-1 font-mono text-xs font-bold text-blue-700">
                                ${escapeHtml(currency)} <span data-line-total>0.00</span>
                            </div>
                        </td>
                        <td class="whitespace-nowrap px-3 py-2.5 align-top text-right">
                            <div class="flex flex-col items-end gap-1.5">
                                <div class="flex items-center gap-1.5">
                                    <button type="button" data-duplicate-row title="Duplicate row"
                                            class="rounded border border-slate-300 bg-white px-2 py-1 text-[10px] font-medium text-slate-700 hover:bg-slate-100">
                                        Copy
                                    </button>
                                    <button type="button" data-remove-row title="Remove row"
                                            class="rounded border border-rose-200 bg-rose-50 px-2 py-1 text-[10px] font-medium text-rose-700 hover:bg-rose-100">
                                        Del
                                    </button>
                                </div>
                                <button type="button" data-toggle-details
                                        class="inline-flex items-center gap-1 rounded border border-slate-200 bg-slate-50 px-2 py-0.5 text-[10px] text-slate-600 hover:border-blue-200 hover:text-blue-700">
                                    <span>Notes / Photo</span>
                                    <span data-details-badge class="hidden rounded-full bg-blue-100 px-1 font-mono text-[9px] font-bold text-blue-700"></span>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr data-details-row class="${startExpanded ? '' : 'hidden'} bg-blue-50/30">
                        <td colspan="7" class="space-y-2.5 px-4 py-3">
                            <div data-measurement-preview class="hidden flex flex-wrap items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50/60 px-3 py-1.5"></div>
                            <div class="grid gap-2.5 sm:grid-cols-3">
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600">Color / Brand / Fabric</label>
                                    <input name="items[${idx}][color_brand]" data-color-brand type="text"
                                           value="${escapeHtml(data.color_brand ?? '')}"
                                           placeholder="e.g., Navy / Raymond"
                                           class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 placeholder-slate-400 focus:border-blue-950 focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600">Pre-wash Stain / Damage Notes</label>
                                    <input name="items[${idx}][stain_notes]" data-stain-notes type="text"
                                           value="${escapeHtml(data.stain_notes ?? '')}"
                                           placeholder="e.g., Tea stain on lapel"
                                           class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 placeholder-slate-400 focus:border-blue-950 focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-600">Tailoring / Press Instructions</label>
                                    <input name="items[${idx}][instructions]" data-instructions type="text"
                                           value="${escapeHtml(data.instructions ?? '')}"
                                           placeholder="e.g., Cutaway collar, medium starch"
                                           class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900 placeholder-slate-400 focus:border-blue-950 focus:outline-none">
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-[11px] font-medium text-slate-600">Photos (Max 4):</span>
                                    <select name="items[${idx}][photo_type]" data-photo-type
                                            class="rounded border border-slate-300 bg-white px-2 py-1 text-[11px] text-slate-700 focus:border-blue-950 focus:outline-none">
                                        <option value="stain_before" ${initialPhotoType === 'stain_before' ? 'selected' : ''}>Stain / Pre-check</option>
                                        <option value="fabric" ${initialPhotoType === 'fabric' ? 'selected' : ''}>Fabric Sample</option>
                                        <option value="design" ${initialPhotoType === 'design' ? 'selected' : ''}>Design Reference</option>
                                        <option value="finished" ${initialPhotoType === 'finished' ? 'selected' : ''}>Finished</option>
                                    </select>
                                    <button type="button" data-choose-photos
                                            class="cursor-pointer rounded border border-blue-200 bg-blue-50 px-2.5 py-1 text-[11px] font-medium text-blue-700 hover:bg-blue-100">
                                        Choose Images
                                    </button>
                                    <input name="items[${idx}][photos][]" data-photos type="file" accept="image/*" multiple class="hidden">
                                    <span data-photo-count class="text-[11px] text-slate-400">No files</span>
                                </div>
                                <div data-photo-previews class="hidden flex-wrap gap-1.5"></div>
                            </div>
                        </td>
                    </tr>
                `;

                const serviceSelect = tbody.querySelector('[data-service]');
                const serviceTypeSelect = tbody.querySelector('[data-service-type]');
                const typePill = tbody.querySelector('[data-type-pill]');
                const unitInput = tbody.querySelector('[data-unit]');
                const garmentInput = tbody.querySelector('[data-garment]');
                const qtyInput = tbody.querySelector('[data-qty]');
                const measurementSelect = tbody.querySelector('[data-measurement]');
                const photosInput = tbody.querySelector('[data-photos]');
                const detailsRow = tbody.querySelector('[data-details-row]');

                let lastAutoGarment = matchedService ? matchedService.name : '';
                if (!data.garment_name && matchedService) {
                    garmentInput.dataset.autoFilled = '1';
                }
                garmentInput.required = !defaultServiceId;

                function updateTypeBadge(typeVal) {
                    typePill.className = `rounded border px-1 py-0 text-[9px] font-medium ${serviceTypeBadges[typeVal] || 'bg-slate-100 text-slate-700 border-slate-200'}`;
                    typePill.textContent = serviceTypeLabels[typeVal] || typeVal;
                }

                function syncServicePrice() {
                    const opt = serviceSelect.options[serviceSelect.selectedIndex];
                    if (opt && opt.value) {
                        unitInput.value = urgentCheckbox.checked ? opt.dataset.urgent : opt.dataset.base;
                        serviceTypeSelect.value = opt.dataset.type || 'tailoring';
                        updateTypeBadge(serviceTypeSelect.value);
                        if (!garmentInput.value.trim() || garmentInput.value === lastAutoGarment) {
                            garmentInput.value = opt.dataset.name;
                            lastAutoGarment = opt.dataset.name;
                        }
                        garmentInput.required = false;
                    } else {
                        garmentInput.required = true;
                    }
                    recalculate();
                }

                serviceSelect.addEventListener('change', syncServicePrice);
                serviceTypeSelect.addEventListener('change', () => updateTypeBadge(serviceTypeSelect.value));
                measurementSelect.addEventListener('change', () => {
                    renderMeasurementPreview(tbody);
                    if (measurementSelect.value) {
                        detailsRow.classList.remove('hidden');
                    }
                });

                tbody.querySelector('[data-toggle-details]').addEventListener('click', () => {
                    detailsRow.classList.toggle('hidden');
                });

                tbody.querySelector('[data-qty-dec]').addEventListener('click', () => {
                    const current = parseInt(qtyInput.value || '1', 10);
                    qtyInput.value = String(Math.max(1, current - 1));
                    recalculate();
                });

                tbody.querySelector('[data-qty-inc]').addEventListener('click', () => {
                    const current = parseInt(qtyInput.value || '1', 10);
                    qtyInput.value = String(Math.min(500, current + 1));
                    recalculate();
                });

                tbody.querySelector('[data-duplicate-row]').addEventListener('click', () => {
                    addRow({
                        service_id: serviceSelect.value,
                        service_type: serviceTypeSelect.value,
                        garment_name: garmentInput.value,
                        quantity: qtyInput.value,
                        unit_price: unitInput.value,
                        addon_price: tbody.querySelector('[data-addon]').value,
                        customer_measurement_id: measurementSelect.value,
                        color_brand: tbody.querySelector('[data-color-brand]').value,
                        stain_notes: tbody.querySelector('[data-stain-notes]').value,
                        instructions: tbody.querySelector('[data-instructions]').value,
                        photo_type: tbody.querySelector('[data-photo-type]').value,
                    });
                });

                tbody.querySelector('[data-remove-row]').addEventListener('click', () => {
                    if (itemsTable.querySelectorAll('[data-item-row]').length <= 1) {
                        return;
                    }
                    tbody.remove();
                    recalculate();
                });

                tbody.querySelector('[data-choose-photos]').addEventListener('click', () => {
                    photosInput.click();
                });

                photosInput.addEventListener('change', () => {
                    const previewBox = tbody.querySelector('[data-photo-previews]');
                    const countLabel = tbody.querySelector('[data-photo-count]');
                    previewBox.innerHTML = '';
                    const files = Array.from(photosInput.files || []);
                    previewBox.classList.toggle('hidden', files.length === 0);
                    previewBox.classList.toggle('flex', files.length > 0);
                    if (files.length > 4) {
                        countLabel.textContent = `${files.length} selected (max 4 allowed!)`;
                        countLabel.className = 'text-[11px] font-medium text-rose-600';
                    } else if (files.length === 0) {
                        countLabel.textContent = 'No files';
                        countLabel.className = 'text-[11px] text-slate-400';
                    } else {
                        countLabel.textContent = `${files.length} image${files.length > 1 ? 's' : ''}`;
                        countLabel.className = 'text-[11px] font-medium text-blue-700';
                    }

                    files.slice(0, 4).forEach((file) => {
                        const reader = new FileReader();
                        reader.onload = (ev) => {
                            const img = document.createElement('img');
                            img.src = ev.target?.result;
                            img.alt = file.name;
                            img.className = 'h-9 w-9 rounded border border-slate-200 object-cover';
                            previewBox.appendChild(img);
                        };
                        reader.readAsDataURL(file);
                    });
                    updateDetailsBadge(tbody);
                });

                tbody.querySelectorAll('[data-color-brand], [data-stain-notes], [data-instructions]').forEach((el) => {
                    el.addEventListener('input', () => updateDetailsBadge(tbody));
                });

                tbody.querySelectorAll('input[type="number"]').forEach((inp) => inp.addEventListener('input', recalculate));

                itemsTable.insertBefore(tbody, itemsTableFoot);
                renderMeasurementPreview(tbody);
                updateDetailsBadge(tbody);
                recalculate();
                return tbody;
            }

            openNewCustomerModalBtn.addEventListener('click', () => openNewCustomerModal(customerSearch.value));
            customerModal.querySelectorAll('[data-close-pos-customer-modal]').forEach((btn) => {
                btn.addEventListener('click', closeNewCustomerModal);
            });
            customerModal.addEventListener('click', (e) => {
                if (e.target === customerModal) {
                    closeNewCustomerModal();
                }
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !customerModal.classList.contains('hidden')) {
                    closeNewCustomerModal();
                }
            });

            customerModalForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                customerModalErrors.innerHTML = '';
                customerModalErrors.classList.add('hidden');
                customerModalSubmit.disabled = true;
                const origLabel = customerModalSubmit.textContent;
                customerModalSubmit.textContent = 'Creating...';

                try {
                    const res = await fetch(customerModalForm.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: new FormData(customerModalForm),
                    });

                    const payload = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        const fieldErrors = payload.errors ? Object.values(payload.errors).flat() : [];
                        const messages = fieldErrors.length > 0
                            ? fieldErrors
                            : [payload.message || 'Unable to create customer. Please check the details and try again.'];
                        customerModalErrors.innerHTML = `<ul class="list-disc space-y-1 pl-4">${messages.map((m) => `<li>${escapeHtml(m)}</li>`).join('')}</ul>`;
                        customerModalErrors.classList.remove('hidden');
                        return;
                    }

                    const created = payload.customer;
                    if (created) {
                        if (!customers.some((c) => String(c.id) === String(created.id))) {
                            customers.unshift(created);
                            const opt = document.createElement('option');
                            opt.value = created.id;
                            opt.textContent = `${created.name} — ${created.phone}`;
                            customerSelect.appendChild(opt);
                        }
                        customerMeasurements[created.id] = created.measurements || [];
                        customerSearch.value = '';
                        closeNewCustomerModal();
                        selectCustomerById(created.id);
                    }
                } catch (err) {
                    customerModalErrors.textContent = 'Network error while creating customer. Please try again.';
                    customerModalErrors.classList.remove('hidden');
                } finally {
                    customerModalSubmit.disabled = false;
                    customerModalSubmit.textContent = origLabel;
                }
            });

            let customerSearchTimer = null;

            async function fetchRemoteCustomers(term) {
                if (!term || term.length < 2) {
                    customerSearchStatus.classList.add('hidden');
                    return;
                }
                customerSearchStatus.textContent = 'Searching customers...';
                customerSearchStatus.classList.remove('hidden');
                try {
                    const res = await fetch(`{{ route('customers.search') }}?q=${encodeURIComponent(term)}`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (!res.ok) {
                        return;
                    }
                    const payload = await res.json();
                    (payload.customers || []).forEach((remote) => {
                        if (!customers.some((c) => String(c.id) === String(remote.id))) {
                            customers.push(remote);
                            const opt = document.createElement('option');
                            opt.value = remote.id;
                            opt.textContent = `${remote.name} — ${remote.phone}`;
                            customerSelect.appendChild(opt);
                        }
                        customerMeasurements[remote.id] = remote.measurements || [];
                    });
                    renderCustomerOptions(false);
                } catch (e) {
                    // Ignore transient search errors and fall back to preloaded options.
                } finally {
                    customerSearchStatus.classList.add('hidden');
                }
            }

            customerSelectTrigger.addEventListener('click', () => {
                if (isCustomerDropdownOpen) {
                    closeCustomerDropdown();
                } else {
                    openCustomerDropdown();
                }
            });

            customerSelectTrigger.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    openCustomerDropdown();
                }
            });

            customerClearBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                customerSelect.value = '';
                customerSearch.value = '';
                syncCustomerTriggerDisplay();
                updateSelectedCustomerCard();
                refreshAllMeasurementSelects();
                if (isCustomerDropdownOpen) {
                    renderCustomerOptions(false);
                }
            });

            customerSearch.addEventListener('input', () => {
                renderCustomerOptions(false);
                clearTimeout(customerSearchTimer);
                const term = (customerSearch.value || '').trim();
                if (term.length >= 2) {
                    customerSearchTimer = setTimeout(() => fetchRemoteCustomers(term), 220);
                } else {
                    customerSearchStatus.classList.add('hidden');
                }
            });

            customerSearch.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    if (filteredCustomers.length > 0) {
                        highlightedCustomerIdx = (highlightedCustomerIdx + 1) % filteredCustomers.length;
                        renderCustomerOptions(true);
                        scrollHighlightedOptionIntoView();
                    }
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    if (filteredCustomers.length > 0) {
                        highlightedCustomerIdx = highlightedCustomerIdx <= 0
                            ? filteredCustomers.length - 1
                            : highlightedCustomerIdx - 1;
                        renderCustomerOptions(true);
                        scrollHighlightedOptionIntoView();
                    }
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (highlightedCustomerIdx >= 0 && filteredCustomers[highlightedCustomerIdx]) {
                        selectCustomerById(filteredCustomers[highlightedCustomerIdx].id);
                    }
                } else if (e.key === 'Escape') {
                    e.preventDefault();
                    closeCustomerDropdown(true);
                }
            });

            clearCustomerSearch.addEventListener('click', () => {
                customerSearch.value = '';
                customerSearchStatus.classList.add('hidden');
                renderCustomerOptions(false);
                customerSearch.focus();
            });

            document.addEventListener('click', (e) => {
                if (isCustomerDropdownOpen && !customerCombobox.contains(e.target)) {
                    closeCustomerDropdown();
                }
            });

            customerSelect.addEventListener('invalid', () => {
                customerSelectTrigger.classList.add('border-rose-500');
                openCustomerDropdown();
            });

            customerSelect.addEventListener('change', () => {
                syncCustomerTriggerDisplay();
                updateSelectedCustomerCard();
                refreshAllMeasurementSelects();
            });

            document.querySelectorAll('.delivery-preset').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const days = parseInt(btn.dataset.deliveryDays || '0', 10);
                    const date = new Date();
                    date.setDate(date.getDate() + days);
                    const yyyy = date.getFullYear();
                    const mm = String(date.getMonth() + 1).padStart(2, '0');
                    const dd = String(date.getDate()).padStart(2, '0');
                    deliveryDateInput.value = `${yyyy}-${mm}-${dd}`;
                });
            });

            urgentCheckbox.addEventListener('change', () => {
                const isUrgent = urgentCheckbox.checked;
                headerUrgentBadge.classList.toggle('hidden', !isUrgent);
                headerUrgentBadge.classList.toggle('inline-flex', isUrgent);
                urgentStatusPill.textContent = isUrgent ? 'EXPRESS ON' : 'STANDARD';
                urgentStatusPill.className = isUrgent
                    ? 'rounded-full px-2.5 py-0.5 text-xs font-semibold bg-amber-100 text-amber-800'
                    : 'rounded-full px-2.5 py-0.5 text-xs font-semibold bg-slate-200 text-slate-600';

                itemsTable.querySelectorAll('[data-item-row]').forEach((row) => {
                    const sel = row.querySelector('[data-service]');
                    const opt = sel.options[sel.selectedIndex];
                    if (opt && opt.value) {
                        row.querySelector('[data-unit]').value = isUrgent ? opt.dataset.urgent : opt.dataset.base;
                    }
                    const currentVal = sel.value;
                    sel.innerHTML = buildServiceOptionsHtml(currentVal);
                });

                recalculate();
            });

            document.querySelectorAll('.gst-preset').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (taxRateInput) {
                        taxRateInput.value = btn.dataset.gstPreset || '0';
                        recalculate();
                    }
                });
            });

            document.querySelectorAll('.pay-preset').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const ratio = parseFloat(btn.dataset.payRatio || '0');
                    advanceInput.value = (currentTotal * ratio).toFixed(2);
                    recalculate();
                });
            });

            [discountInput, taxRateInput, advanceInput].filter(Boolean).forEach((el) => {
                el.addEventListener('input', recalculate);
            });

            function addCustomRowAndFocus() {
                const newRow = addRow({ service_id: '', garment_name: '', quantity: 1, unit_price: 0, addon_price: 0 });
                newRow.querySelector('[data-garment]')?.focus();
            }

            document.getElementById('add-item-btn').addEventListener('click', addCustomRowAndFocus);
            document.getElementById('add-table-row-btn').addEventListener('click', addCustomRowAndFocus);

            document.getElementById('reset-pos-btn').addEventListener('click', () => {
                if (confirm('Reset this POS order form and clear all entered items?')) {
                    window.location.href = @json(route('pos.create'));
                }
            });

            form.addEventListener('submit', () => {
                submitBtn.disabled = true;
                submitBtnText.textContent = 'Booking Order...';
            });

            syncCustomerTriggerDisplay();
            updateSelectedCustomerCard();

            if (Array.isArray(oldItems) && oldItems.length > 0) {
                oldItems.forEach((item) => addRow(item));
            } else {
                addRow();
            }
        })();
    </script>
@endsection
