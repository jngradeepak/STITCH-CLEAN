@extends('layouts.app')

@section('title', 'Counter POS — Book Order')

@section('content')
    @php
        $currency = $company->currency ?: 'INR';
        $isGst = $company->tax_mode === 'gst';
        $defaultCustomerId = old('customer_id', $selectedCustomer?->id);
        $hasOldWalkIn = old('customer_id') === null && (filled(old('customer_name')) || filled(old('customer_phone')));
        $startWalkIn = $hasOldWalkIn || ($customers->isEmpty() && ! $defaultCustomerId);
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
            'total_orders' => (int) ($c->total_orders ?? 0),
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
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-800 pb-5">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl font-bold tracking-tight text-white">Counter POS</h1>
                <span class="rounded-full border border-emerald-500/30 bg-emerald-500/10 px-2.5 py-0.5 text-xs font-medium text-emerald-300">
                    New Order
                </span>
                <span id="header-urgent-badge"
                      class="{{ $oldIsUrgent ? 'inline-flex' : 'hidden' }} items-center gap-1 rounded-full border border-amber-500/40 bg-amber-500/15 px-2.5 py-0.5 text-xs font-semibold text-amber-300">
                    Express Rates Active
                </span>
                @if ($branches->count() === 1 && $branches->first())
                    <span class="rounded-full border border-slate-700 bg-slate-900 px-2.5 py-0.5 text-xs text-slate-300">
                        Branch: {{ $branches->first()->name }}
                    </span>
                @endif
            </div>
            <p class="mt-1 text-sm text-slate-400">
                Fast mixed booking for Tailoring, Alteration &amp; Dry Cleaning with instant tag generation.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <div class="rounded-lg border border-slate-800 bg-slate-900/80 px-3 py-1.5 text-xs text-slate-300">
                <span id="header-item-count" class="font-mono font-semibold text-white">1</span> item(s) •
                <span id="header-piece-count" class="font-mono font-semibold text-emerald-400">1</span> pc(s)
            </div>
            <button type="button" id="reset-pos-btn"
                    class="rounded-lg border border-slate-700 px-3.5 py-2 text-xs font-medium text-slate-300 transition hover:bg-slate-800 hover:text-white">
                Reset Form
            </button>
            <a href="{{ route('orders.index') }}"
               class="rounded-lg border border-slate-700 bg-slate-900 px-4 py-2 text-xs font-medium text-slate-200 transition hover:bg-slate-800">
                All Orders
            </a>
        </div>
    </div>

    <form id="pos-order-form" method="POST" action="{{ route('pos.store') }}" enctype="multipart/form-data"
          class="mt-6 grid items-start gap-6 lg:grid-cols-12">
        @csrf

        @if ($branches->count() <= 1 && $activeBranchId)
            <input type="hidden" name="branch_id" value="{{ $activeBranchId }}">
        @endif

        {{-- Left Column: Customer, Schedule & Garments --}}
        <div class="space-y-6 lg:col-span-8">

            {{-- Step 1: Customer & Order Schedule --}}
            <section class="rounded-2xl border border-slate-800 bg-slate-900/70 p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-800/80 pb-4">
                    <div class="flex items-center gap-2.5">
                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-emerald-500/15 font-mono text-xs font-bold text-emerald-400 ring-1 ring-emerald-500/30">
                            1
                        </span>
                        <h2 class="text-base font-semibold text-white">Customer &amp; Schedule</h2>
                    </div>

                    {{-- Mode Switcher: Existing vs Walk-in --}}
                    <div class="inline-flex rounded-lg border border-slate-700/80 bg-slate-950 p-0.5 text-xs">
                        <button type="button" id="mode-existing-btn"
                                class="rounded-md px-3 py-1.5 font-medium transition {{ ! $startWalkIn ? 'bg-emerald-500 text-slate-950' : 'text-slate-300 hover:text-white' }}">
                            Existing Customer
                        </button>
                        <button type="button" id="mode-walkin-btn"
                                class="rounded-md px-3 py-1.5 font-medium transition {{ $startWalkIn ? 'bg-emerald-500 text-slate-950' : 'text-slate-300 hover:text-white' }}">
                            + New Walk-in
                        </button>
                    </div>
                </div>

                {{-- Existing Customer Panel --}}
                <div id="existing-customer-panel" class="mt-4 space-y-3 {{ $startWalkIn ? 'hidden' : '' }}">
                    <div class="grid gap-3 sm:grid-cols-12">
                        <div class="sm:col-span-5">
                            <label for="customer_search" class="block text-xs font-medium text-slate-400">
                                Quick Search Customer
                            </label>
                            <div class="relative mt-1.5">
                                <input id="customer_search" type="text" autocomplete="off"
                                       placeholder="Type name or mobile..."
                                       class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3.5 py-2 text-sm text-white placeholder-slate-500 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                                <button type="button" id="clear-customer-search"
                                        class="hidden absolute inset-y-0 right-2.5 items-center text-xs text-slate-400 hover:text-white">
                                    Clear
                                </button>
                            </div>
                        </div>

                        <div class="sm:col-span-7">
                            <label for="customer_id" class="block text-xs font-medium text-slate-400">
                                Select Customer <span class="text-rose-400">*</span>
                            </label>
                            <select id="customer_id" name="customer_id"
                                    class="mt-1.5 w-full rounded-lg border @error('customer_id') border-rose-500 @else border-slate-700 @enderror bg-slate-950 px-3.5 py-2 text-sm text-white focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                                <option value="">-- Choose Customer or Switch to Walk-in --</option>
                                @foreach ($customers as $c)
                                    <option value="{{ $c->id }}" @selected((string) $defaultCustomerId === (string) $c->id)>
                                        {{ $c->name }} — {{ $c->phone }}
                                    </option>
                                @endforeach
                            </select>
                            @error('customer_id')
                                <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Selected Customer Context Card --}}
                    <div id="selected-customer-card"
                         class="hidden rounded-xl border border-emerald-500/25 bg-slate-950/80 px-4 py-3 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <span id="sc-name" class="text-sm font-semibold text-white"></span>
                                <span id="sc-phone" class="rounded bg-slate-800 px-2 py-0.5 font-mono text-slate-200"></span>
                                <span id="sc-orders" class="rounded-full bg-emerald-500/15 px-2.5 py-0.5 font-medium text-emerald-300"></span>
                                <span id="sc-measurements" class="rounded-full bg-slate-800 px-2.5 py-0.5 text-slate-300"></span>
                            </div>
                            <a id="sc-profile-link" href="#" target="_blank"
                               class="font-medium text-emerald-400 hover:underline">
                                View Measurement Book &rarr;
                            </a>
                        </div>
                        <p id="sc-notes" class="mt-1.5 hidden text-amber-300"></p>
                    </div>
                </div>

                {{-- Walk-in Customer Panel --}}
                <div id="walkin-customer-panel" class="mt-4 grid gap-4 sm:grid-cols-2 {{ $startWalkIn ? '' : 'hidden' }}">
                    <div>
                        <label for="customer_name" class="block text-xs font-medium text-slate-400">
                            Customer Name <span class="text-rose-400">*</span>
                        </label>
                        <input id="customer_name" name="customer_name" type="text"
                               value="{{ old('customer_name') }}"
                               placeholder="e.g., Harish Sharma"
                               {{ $startWalkIn ? 'required' : 'disabled' }}
                               class="mt-1.5 w-full rounded-lg border @error('customer_name') border-rose-500 @else border-slate-700 @enderror bg-slate-950 px-3.5 py-2 text-sm text-white placeholder-slate-500 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                        @error('customer_name')
                            <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="customer_phone" class="block text-xs font-medium text-slate-400">
                            Mobile Number <span class="text-rose-400">*</span>
                        </label>
                        <input id="customer_phone" name="customer_phone" type="tel"
                               value="{{ old('customer_phone') }}"
                               placeholder="e.g., 9876543210"
                               {{ $startWalkIn ? 'required' : 'disabled' }}
                               class="mt-1.5 w-full rounded-lg border @error('customer_phone') border-rose-500 @else border-slate-700 @enderror bg-slate-950 px-3.5 py-2 font-mono text-sm text-white placeholder-slate-500 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                        @error('customer_phone')
                            <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Order Dates, Branch & Express Toggle --}}
                <div class="mt-5 grid gap-4 border-t border-slate-800/80 pt-4 sm:grid-cols-2 lg:grid-cols-4">
                    @if ($branches->count() > 1)
                        <div>
                            <label for="branch_id" class="block text-xs font-medium text-slate-400">Branch</label>
                            <select id="branch_id" name="branch_id"
                                    class="mt-1.5 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}" @selected((string) old('branch_id', $activeBranchId) === (string) $branch->id)>
                                        {{ $branch->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <label for="order_date" class="block text-xs font-medium text-slate-400">Order Date</label>
                        <input id="order_date" name="order_date" type="date"
                               value="{{ old('order_date', now()->toDateString()) }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                    </div>

                    <div>
                        <label for="trial_date" class="block text-xs font-medium text-slate-400">
                            Trial Date <span class="text-slate-500">(Optional)</span>
                        </label>
                        <input id="trial_date" name="trial_date" type="date"
                               value="{{ old('trial_date') }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                    </div>

                    <div class="{{ $branches->count() <= 1 ? 'sm:col-span-2 lg:col-span-2' : '' }}">
                        <div class="flex items-center justify-between">
                            <label for="delivery_date" class="block text-xs font-medium text-slate-400">Delivery Date</label>
                            <div class="flex gap-1">
                                @foreach ([0 => 'Today', 2 => '+2d', 4 => '+4d', 7 => '+7d'] as $days => $label)
                                    <button type="button" data-delivery-days="{{ $days }}"
                                            class="delivery-preset rounded bg-slate-800 px-1.5 py-0.5 text-[10px] font-medium text-slate-300 hover:bg-slate-700 hover:text-white">
                                        {{ $label }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                        <input id="delivery_date" name="delivery_date" type="date"
                               value="{{ old('delivery_date', now()->addDays(4)->toDateString()) }}"
                               class="mt-1.5 w-full rounded-lg border @error('delivery_date') border-rose-500 @else border-slate-700 @enderror bg-slate-950 px-3 py-2 text-sm text-white focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                        @error('delivery_date')
                            <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Express / Urgent Toggle Strip --}}
                <div class="mt-4">
                    <label for="is_urgent"
                           class="flex cursor-pointer items-center justify-between gap-4 rounded-xl border border-slate-800 bg-slate-950/70 px-4 py-3 transition hover:border-amber-500/40">
                        <div class="flex items-center gap-3">
                            <input id="is_urgent" type="checkbox" name="is_urgent" value="1" @checked($oldIsUrgent)
                                   class="h-4 w-4 rounded border-slate-600 bg-slate-900 text-amber-500 focus:ring-amber-500">
                            <div>
                                <div class="text-sm font-medium text-amber-300">Urgent / Express Priority Order</div>
                                <div class="text-xs text-slate-400">Automatically switches catalog items to express pricing</div>
                            </div>
                        </div>
                        <span id="urgent-status-pill"
                              class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $oldIsUrgent ? 'bg-amber-500/20 text-amber-300' : 'bg-slate-800 text-slate-400' }}">
                            {{ $oldIsUrgent ? 'EXPRESS ON' : 'STANDARD' }}
                        </span>
                    </label>
                </div>
            </section>

            {{-- Step 2: Garments & Services --}}
            <section class="rounded-2xl border border-slate-800 bg-slate-900/70 p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-800/80 pb-4">
                    <div class="flex items-center gap-2.5">
                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-emerald-500/15 font-mono text-xs font-bold text-emerald-400 ring-1 ring-emerald-500/30">
                            2
                        </span>
                        <div>
                            <h2 class="text-base font-semibold text-white">Garments &amp; Services</h2>
                            <p class="text-xs text-slate-400">Pick from catalog below or add a custom garment item.</p>
                        </div>
                    </div>

                    <button type="button" id="add-item-btn"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-500/40 bg-emerald-500/15 px-3.5 py-2 text-xs font-semibold text-emerald-300 transition hover:bg-emerald-500/25">
                        + Custom / Blank Item
                    </button>
                </div>

                {{-- Quick Catalog Picker --}}
                @if ($services->isNotEmpty())
                    <div class="mt-4 rounded-xl border border-slate-800 bg-slate-950/70 p-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap gap-1.5" id="catalog-filter-tabs">
                                <button type="button" data-type-filter="all"
                                        class="catalog-tab rounded-lg bg-emerald-500 px-2.5 py-1 text-xs font-semibold text-slate-950">
                                    All
                                </button>
                                <button type="button" data-type-filter="tailoring"
                                        class="catalog-tab rounded-lg bg-slate-800 px-2.5 py-1 text-xs font-medium text-slate-300 hover:bg-slate-700">
                                    Tailoring
                                </button>
                                <button type="button" data-type-filter="dry_clean"
                                        class="catalog-tab rounded-lg bg-slate-800 px-2.5 py-1 text-xs font-medium text-slate-300 hover:bg-slate-700">
                                    Dry Clean
                                </button>
                                <button type="button" data-type-filter="alteration"
                                        class="catalog-tab rounded-lg bg-slate-800 px-2.5 py-1 text-xs font-medium text-slate-300 hover:bg-slate-700">
                                    Alteration
                                </button>
                            </div>

                            <input id="catalog-search-input" type="text" placeholder="Filter services..."
                                   class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 text-xs text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none sm:w-52">
                        </div>

                        <div id="quick-service-grid" class="mt-3 grid max-h-44 gap-2 overflow-y-auto pr-1 sm:grid-cols-2 lg:grid-cols-3">
                            {{-- Populated by JS --}}
                        </div>
                    </div>
                @endif

                @error('items')
                    <div class="mt-4 rounded-lg border border-rose-500/30 bg-rose-500/10 px-3 py-2 text-xs text-rose-300">
                        {{ $message }}
                    </div>
                @enderror

                {{-- Items Table --}}
                <div class="mt-4 overflow-x-auto rounded-xl border border-slate-800 bg-slate-950/75">
                    <table id="items-table" class="w-full min-w-[700px] text-left text-xs">
                        <thead class="border-b border-slate-800 bg-slate-900/95 text-[11px] uppercase tracking-wider text-slate-400">
                            <tr>
                                <th class="w-10 px-3 py-2.5 text-center">#</th>
                                <th class="px-3 py-2.5">Service, Garment &amp; Measurement</th>
                                <th class="w-24 px-2 py-2.5 text-center">Qty</th>
                                <th class="w-24 px-2 py-2.5">Rate ({{ $currency }})</th>
                                <th class="w-20 px-2 py-2.5">Add-on</th>
                                <th class="w-24 px-3 py-2.5 text-right">Total</th>
                                <th class="w-28 px-3 py-2.5 text-right">Action</th>
                            </tr>
                        </thead>
                        {{-- Dynamic <tbody data-item-row> rows injected here by JS --}}
                        <tfoot class="border-t border-slate-800 bg-slate-900/70 text-xs">
                            <tr>
                                <td colspan="2" class="px-3 py-2.5">
                                    <button type="button" id="add-table-row-btn"
                                            class="inline-flex items-center gap-1 rounded-md border border-emerald-500/40 bg-emerald-500/10 px-2.5 py-1 text-xs font-semibold text-emerald-300 transition hover:bg-emerald-500/20">
                                        + Add Row
                                    </button>
                                </td>
                                <td class="px-2 py-2.5 text-center font-mono font-semibold text-slate-200">
                                    <span id="table-total-pieces">1</span> pcs
                                </td>
                                <td colspan="2" class="px-2 py-2.5 text-right text-slate-400">Table Subtotal</td>
                                <td class="px-3 py-2.5 text-right font-mono font-bold text-emerald-400">
                                    {{ $currency }} <span id="table-subtotal">0.00</span>
                                </td>
                                <td class="px-3 py-2.5"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        </div>

        {{-- Right Column: Sticky Billing & Payment Terminal --}}
        <aside class="space-y-4 lg:sticky lg:top-6 lg:col-span-4">
            <div class="rounded-2xl border border-slate-800 bg-slate-900/90 p-5 sm:p-6 shadow-xl shadow-black/20">
                <div class="flex items-center justify-between border-b border-slate-800 pb-4">
                    <div class="flex items-center gap-2.5">
                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-emerald-500/15 font-mono text-xs font-bold text-emerald-400 ring-1 ring-emerald-500/30">
                            3
                        </span>
                        <h2 class="text-base font-semibold text-white">Billing &amp; Payment</h2>
                    </div>
                    <span class="rounded bg-slate-800 px-2 py-0.5 font-mono text-[11px] font-medium text-slate-300">
                        {{ $currency }}
                    </span>
                </div>

                {{-- Financial Breakdown --}}
                <div class="mt-4 space-y-3.5 text-sm">
                    <div class="flex items-center justify-between text-slate-300">
                        <span>Subtotal (<span id="summary-pieces-inline" class="font-mono">1</span> pcs)</span>
                        <span class="font-mono font-semibold text-white">
                            {{ $currency }} <span id="summary-subtotal">0.00</span>
                        </span>
                    </div>

                    <div>
                        <label for="discount" class="block text-xs font-medium text-slate-400">
                            Discount ({{ $currency }})
                        </label>
                        <input id="discount" name="discount" type="number" step="0.01" min="0"
                               value="{{ old('discount', 0) }}"
                               class="mt-1.5 w-full rounded-lg border @error('discount') border-rose-500 @else border-slate-700 @enderror bg-slate-950 px-3.5 py-2 font-mono text-sm text-white focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                        @error('discount')
                            <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    @if ($isGst)
                        <div class="rounded-xl border border-slate-800 bg-slate-950/60 p-3 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <label for="tax_rate" class="text-xs font-medium text-slate-400">GST %</label>
                                <div class="flex gap-1">
                                    @foreach ([0, 5, 12, 18] as $rate)
                                        <button type="button" data-gst-preset="{{ $rate }}"
                                                class="gst-preset rounded bg-slate-800 px-2 py-0.5 font-mono text-[11px] text-slate-300 hover:bg-slate-700 hover:text-white">
                                            {{ $rate }}%
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                            <input id="tax_rate" name="tax_rate" type="number" step="0.01" min="0" max="28"
                                   value="{{ old('tax_rate', 5) }}"
                                   class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 font-mono text-sm text-white focus:border-emerald-500 focus:outline-none">
                            <div class="flex justify-between text-xs text-slate-400">
                                <span>Taxable: <span id="summary-taxable" class="font-mono text-slate-200">0.00</span></span>
                                <span>GST: <span id="summary-tax" class="font-mono text-slate-200">+0.00</span></span>
                            </div>
                        </div>
                    @endif

                    <div class="flex items-center justify-between border-t border-slate-800 pt-3.5">
                        <span class="text-base font-bold text-white">Grand Total</span>
                        <span class="font-mono text-xl font-bold text-emerald-400">
                            {{ $currency }} <span id="summary-total">0.00</span>
                        </span>
                    </div>

                    {{-- Payment Mode Pills --}}
                    <div class="border-t border-slate-800 pt-3.5">
                        <span class="block text-xs font-medium text-slate-400">Payment Mode</span>
                        <div class="mt-2 grid grid-cols-2 gap-2">
                            @foreach (['cash' => 'Cash', 'upi' => 'UPI / QR', 'card' => 'Card', 'bank' => 'Bank'] as $modeVal => $modeLabel)
                                <label class="cursor-pointer">
                                    <input type="radio" name="payment_mode" value="{{ $modeVal }}"
                                           class="peer sr-only" @checked($oldPaymentMode === $modeVal)>
                                    <span class="block rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-center text-xs font-semibold text-slate-300 transition peer-checked:border-emerald-500 peer-checked:bg-emerald-500/15 peer-checked:text-emerald-300 hover:border-slate-600">
                                        {{ $modeLabel }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Advance Paid with Quick Fill --}}
                    <div>
                        <div class="flex items-center justify-between">
                            <label for="advance_amount" class="text-xs font-medium text-slate-400">
                                Advance Paid ({{ $currency }})
                            </label>
                            <div class="flex gap-1">
                                <button type="button" data-pay-ratio="0"
                                        class="pay-preset rounded bg-slate-800 px-2 py-0.5 text-[10px] font-medium text-slate-300 hover:bg-slate-700 hover:text-white">
                                    0%
                                </button>
                                <button type="button" data-pay-ratio="0.5"
                                        class="pay-preset rounded bg-slate-800 px-2 py-0.5 text-[10px] font-medium text-slate-300 hover:bg-slate-700 hover:text-white">
                                    50%
                                </button>
                                <button type="button" data-pay-ratio="1"
                                        class="pay-preset rounded bg-emerald-500/20 px-2 py-0.5 text-[10px] font-semibold text-emerald-300 hover:bg-emerald-500/30">
                                    Full
                                </button>
                            </div>
                        </div>
                        <input id="advance_amount" name="advance_amount" type="number" step="0.01" min="0"
                               value="{{ old('advance_amount', 0) }}"
                               class="mt-1.5 w-full rounded-lg border @error('advance_amount') border-rose-500 @else border-slate-700 @enderror bg-slate-950 px-3.5 py-2 font-mono text-sm text-white focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                        @error('advance_amount')
                            <p class="mt-1 text-xs text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Transaction Reference & Rack --}}
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="transaction_ref" class="block text-xs font-medium text-slate-400">
                                Txn / UTR Ref
                            </label>
                            <input id="transaction_ref" name="transaction_ref" type="text"
                                   value="{{ old('transaction_ref') }}"
                                   placeholder="Optional ref #"
                                   class="mt-1.5 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 font-mono text-xs text-white placeholder-slate-500 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                        </div>
                        <div>
                            <label for="rack_location" class="block text-xs font-medium text-slate-400">
                                Rack / Bin
                            </label>
                            <input id="rack_location" name="rack_location" type="text"
                                   value="{{ old('rack_location') }}"
                                   placeholder="e.g., R-12"
                                   class="mt-1.5 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 font-mono text-xs text-white placeholder-slate-500 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none">
                        </div>
                    </div>

                    {{-- Balance Due Banner --}}
                    <div id="balance-card"
                         class="flex items-center justify-between rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm">
                        <span id="balance-label" class="font-medium text-amber-200">Balance Due</span>
                        <span class="font-mono text-base font-bold text-amber-300">
                            {{ $currency }} <span id="summary-balance">0.00</span>
                        </span>
                    </div>
                </div>

                <button type="submit" id="submit-pos-btn"
                        class="mt-5 flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-500 px-4 py-3.5 text-sm font-bold text-slate-950 shadow-lg shadow-emerald-500/10 transition hover:bg-emerald-400 disabled:cursor-not-allowed disabled:opacity-60">
                    <span id="submit-btn-text">Book Order &amp; Generate Tags</span>
                </button>

                <p class="mt-3 text-center text-[11px] text-slate-400">
                    Generates order invoice, garment QR/barcode tags &amp; WhatsApp receipt.
                </p>
            </div>
        </aside>
    </form>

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
            const customerSearch = document.getElementById('customer_search');
            const clearCustomerSearch = document.getElementById('clear-customer-search');
            const existingPanel = document.getElementById('existing-customer-panel');
            const walkinPanel = document.getElementById('walkin-customer-panel');
            const modeExistingBtn = document.getElementById('mode-existing-btn');
            const modeWalkinBtn = document.getElementById('mode-walkin-btn');
            const walkinNameInput = document.getElementById('customer_name');
            const walkinPhoneInput = document.getElementById('customer_phone');
            const selectedCustomerCard = document.getElementById('selected-customer-card');
            const deliveryDateInput = document.getElementById('delivery_date');
            const urgentCheckbox = document.getElementById('is_urgent');
            const headerUrgentBadge = document.getElementById('header-urgent-badge');
            const urgentStatusPill = document.getElementById('urgent-status-pill');
            const discountInput = document.getElementById('discount');
            const taxRateInput = document.getElementById('tax_rate');
            const advanceInput = document.getElementById('advance_amount');
            const quickServiceGrid = document.getElementById('quick-service-grid');
            const catalogSearchInput = document.getElementById('catalog-search-input');
            const submitBtn = document.getElementById('submit-pos-btn');
            const submitBtnText = document.getElementById('submit-btn-text');

            let itemIdx = 0;
            let currentTotal = 0;
            let activeTypeFilter = 'all';
            let isWalkInMode = @json($startWalkIn);

            const serviceTypeLabels = {
                tailoring: 'Tailoring',
                dry_clean: 'Dry Clean',
                alteration: 'Alteration',
            };

            const serviceTypeBadges = {
                tailoring: 'bg-sky-500/15 text-sky-300 border-sky-500/30',
                dry_clean: 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
                alteration: 'bg-purple-500/15 text-purple-300 border-purple-500/30',
            };

            function escapeHtml(value) {
                return String(value ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            // Group services by category for clean optgroups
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

            function renderQuickCatalog() {
                if (!quickServiceGrid) {
                    return;
                }
                const query = (catalogSearchInput?.value || '').trim().toLowerCase();
                const filtered = services.filter((s) => {
                    const matchesType = activeTypeFilter === 'all' || s.service_type === activeTypeFilter;
                    const matchesSearch = !query
                        || s.name.toLowerCase().includes(query)
                        || s.category_name.toLowerCase().includes(query);
                    return matchesType && matchesSearch;
                });

                if (filtered.length === 0) {
                    quickServiceGrid.innerHTML = '<div class="col-span-full py-4 text-center text-xs text-slate-500">No matching services found. Use "+ Custom / Blank Item" above.</div>';
                    return;
                }

                quickServiceGrid.innerHTML = filtered.map((s) => {
                    const price = urgentCheckbox.checked ? s.urgent_price : s.base_price;
                    const badgeClass = serviceTypeBadges[s.service_type] || 'bg-slate-800 text-slate-300 border-slate-700';
                    const typeLabel = serviceTypeLabels[s.service_type] || s.service_type;

                    return `
                        <button type="button" data-quick-service="${s.id}"
                                class="group flex items-center justify-between gap-2 rounded-lg border border-slate-800 bg-slate-900/90 px-3 py-2 text-left transition hover:border-emerald-500/50 hover:bg-slate-900">
                            <div class="min-w-0">
                                <div class="truncate text-xs font-medium text-white group-hover:text-emerald-300">${escapeHtml(s.name)}</div>
                                <div class="mt-0.5 flex items-center gap-1.5">
                                    <span class="rounded border px-1.5 py-0 text-[10px] ${badgeClass}">${escapeHtml(typeLabel)}</span>
                                    <span class="text-[10px] text-slate-500">${s.turnaround_days}d</span>
                                </div>
                            </div>
                            <span class="shrink-0 font-mono text-xs font-semibold ${urgentCheckbox.checked ? 'text-amber-300' : 'text-emerald-400'}">
                                ${Number(price).toFixed(0)}
                            </span>
                        </button>
                    `;
                }).join('');
            }

            // Customer mode & selection
            function setCustomerMode(walkIn) {
                isWalkInMode = walkIn;
                if (walkIn) {
                    existingPanel.classList.add('hidden');
                    walkinPanel.classList.remove('hidden');
                    customerSelect.value = '';
                    walkinNameInput.disabled = false;
                    walkinPhoneInput.disabled = false;
                    walkinNameInput.required = true;
                    walkinPhoneInput.required = true;
                    customerSelect.required = false;
                    modeWalkinBtn.classList.add('bg-emerald-500', 'text-slate-950');
                    modeWalkinBtn.classList.remove('text-slate-300');
                    modeExistingBtn.classList.remove('bg-emerald-500', 'text-slate-950');
                    modeExistingBtn.classList.add('text-slate-300');
                    refreshAllMeasurementSelects();
                } else {
                    walkinPanel.classList.add('hidden');
                    existingPanel.classList.remove('hidden');
                    walkinNameInput.disabled = true;
                    walkinPhoneInput.disabled = true;
                    walkinNameInput.required = false;
                    walkinPhoneInput.required = false;
                    customerSelect.required = true;
                    modeExistingBtn.classList.add('bg-emerald-500', 'text-slate-950');
                    modeExistingBtn.classList.remove('text-slate-300');
                    modeWalkinBtn.classList.remove('bg-emerald-500', 'text-slate-950');
                    modeWalkinBtn.classList.add('text-slate-300');
                    updateSelectedCustomerCard();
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

            function filterCustomerSelect() {
                const term = (customerSearch.value || '').trim().toLowerCase();
                clearCustomerSearch.classList.toggle('hidden', term.length === 0);
                clearCustomerSearch.classList.toggle('flex', term.length > 0);

                const currentVal = customerSelect.value;
                let firstMatchVal = '';
                Array.from(customerSelect.options).forEach((opt) => {
                    if (!opt.value) {
                        opt.hidden = false;
                        return;
                    }
                    const matches = !term || opt.textContent.toLowerCase().includes(term);
                    opt.hidden = !matches;
                    if (matches && !firstMatchVal) {
                        firstMatchVal = opt.value;
                    }
                });

                if (term && firstMatchVal && (!currentVal || customerSelect.options[customerSelect.selectedIndex]?.hidden)) {
                    customerSelect.value = firstMatchVal;
                    updateSelectedCustomerCard();
                    refreshAllMeasurementSelects();
                }
            }

            // Measurement helpers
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
                    `<span class="rounded border border-slate-800 bg-slate-900 px-2 py-0.5 text-[11px] text-slate-300">${escapeHtml(field)}: <strong class="font-mono text-white">${escapeHtml(val)} ${escapeHtml(unit)}</strong></span>`
                ).join('');
                previewEl.innerHTML = chips + (profile.notes ? `<span class="text-[11px] text-amber-300">Note: ${escapeHtml(profile.notes)}</span>` : '');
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

            // Recalculate all line totals & invoice summary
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
                    balanceCard.className = 'flex items-center justify-between rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm';
                    balanceLabel.className = 'font-medium text-emerald-300';
                    balanceLabel.textContent = 'Paid in Full';
                    balanceAmountText.className = 'font-mono text-base font-bold text-emerald-300';
                } else {
                    balanceCard.className = 'flex items-center justify-between rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm';
                    balanceLabel.className = 'font-medium text-amber-200';
                    balanceLabel.textContent = 'Balance Due';
                    balanceAmountText.className = 'font-mono text-base font-bold text-amber-300';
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
                tbody.className = 'divide-y divide-slate-800/60 border-b border-slate-800 transition hover:bg-slate-900/35';
                tbody.innerHTML = `
                    <tr>
                        <td class="px-3 py-3 align-top text-center">
                            <div class="flex flex-col items-center gap-1 pt-1">
                                <span data-item-number class="inline-flex h-5 w-5 items-center justify-center rounded bg-slate-800 font-mono text-[11px] font-bold text-white">1</span>
                                <span data-type-pill class="rounded border px-1 py-0 text-[9px] font-medium ${serviceTypeBadges[initialType] || 'bg-slate-800 text-slate-300 border-slate-700'}">
                                    ${escapeHtml(serviceTypeLabels[initialType] || initialType)}
                                </span>
                            </div>
                        </td>
                        <td class="px-3 py-2.5 align-top">
                            <div class="grid gap-1.5 sm:grid-cols-2">
                                <select name="items[${idx}][service_id]" data-service aria-label="Service"
                                        class="w-full rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white focus:border-emerald-500 focus:outline-none">
                                    ${buildServiceOptionsHtml(defaultServiceId)}
                                </select>
                                <input name="items[${idx}][garment_name]" data-garment type="text"
                                       value="${escapeHtml(initialGarment)}"
                                       placeholder="Garment name *"
                                       class="w-full rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-xs text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none">
                            </div>
                            <div class="mt-1.5 grid gap-1.5 sm:grid-cols-2">
                                <select name="items[${idx}][service_type]" data-service-type aria-label="Work Type"
                                        class="w-full rounded-md border border-slate-800 bg-slate-900/80 px-2 py-1 text-[11px] text-slate-300 focus:border-emerald-500 focus:outline-none">
                                    <option value="tailoring" ${initialType === 'tailoring' ? 'selected' : ''}>Work: Tailoring</option>
                                    <option value="dry_clean" ${initialType === 'dry_clean' ? 'selected' : ''}>Work: Dry Cleaning</option>
                                    <option value="alteration" ${initialType === 'alteration' ? 'selected' : ''}>Work: Alteration</option>
                                </select>
                                <select name="items[${idx}][customer_measurement_id]" data-measurement aria-label="Saved Measurement"
                                        class="w-full rounded-md border border-slate-800 bg-slate-900/80 px-2 py-1 text-[11px] text-slate-300 focus:border-emerald-500 focus:outline-none">
                                    ${measurementOptionsHtml(data.customer_measurement_id)}
                                </select>
                            </div>
                        </td>
                        <td class="px-2 py-2.5 align-top">
                            <div class="flex items-center overflow-hidden rounded-lg border border-slate-700 bg-slate-900">
                                <button type="button" data-qty-dec title="Decrease quantity"
                                        class="px-2 py-1.5 text-xs font-bold text-slate-300 hover:bg-slate-800 hover:text-white">-</button>
                                <input name="items[${idx}][quantity]" data-qty type="number" min="1" max="500" value="${escapeHtml(initialQty)}" required
                                       class="w-full bg-transparent py-1.5 text-center font-mono text-xs text-white focus:outline-none">
                                <button type="button" data-qty-inc title="Increase quantity"
                                        class="px-2 py-1.5 text-xs font-bold text-slate-300 hover:bg-slate-800 hover:text-white">+</button>
                            </div>
                        </td>
                        <td class="px-2 py-2.5 align-top">
                            <input name="items[${idx}][unit_price]" data-unit type="number" step="0.01" min="0"
                                   value="${escapeHtml(initialUnit)}"
                                   class="w-full rounded-lg border border-slate-700 bg-slate-900 px-2 py-1.5 font-mono text-xs text-white focus:border-emerald-500 focus:outline-none">
                        </td>
                        <td class="px-2 py-2.5 align-top">
                            <input name="items[${idx}][addon_price]" data-addon type="number" step="0.01" min="0"
                                   value="${escapeHtml(initialAddon)}"
                                   class="w-full rounded-lg border border-slate-700 bg-slate-900 px-2 py-1.5 font-mono text-xs text-white focus:border-emerald-500 focus:outline-none">
                        </td>
                        <td class="px-3 py-3 align-top text-right">
                            <div class="font-mono text-xs font-bold text-emerald-400 pt-1">
                                <span data-line-total>0.00</span>
                            </div>
                        </td>
                        <td class="px-3 py-2.5 align-top text-right">
                            <div class="flex flex-col items-end gap-1">
                                <div class="flex items-center gap-1">
                                    <button type="button" data-duplicate-row title="Duplicate row"
                                            class="rounded border border-slate-700 px-1.5 py-1 text-[10px] font-medium text-slate-300 hover:bg-slate-800 hover:text-white">
                                        Copy
                                    </button>
                                    <button type="button" data-remove-row title="Remove row"
                                            class="rounded border border-rose-500/30 bg-rose-500/10 px-1.5 py-1 text-[10px] font-medium text-rose-300 hover:bg-rose-500/20">
                                        Del
                                    </button>
                                </div>
                                <button type="button" data-toggle-details
                                        class="inline-flex items-center gap-1 rounded border border-slate-800 bg-slate-900 px-1.5 py-0.5 text-[10px] text-slate-400 hover:border-slate-700 hover:text-slate-200">
                                    <span>Notes / Photo</span>
                                    <span data-details-badge class="hidden rounded-full bg-emerald-500/20 px-1 font-mono text-[9px] font-bold text-emerald-300"></span>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr data-details-row class="${startExpanded ? '' : 'hidden'} bg-slate-900/50">
                        <td colspan="7" class="px-4 py-3 space-y-2.5">
                            <div data-measurement-preview class="hidden flex flex-wrap items-center gap-1.5 rounded-lg border border-slate-800 bg-slate-950/70 px-3 py-1.5"></div>
                            <div class="grid gap-2.5 sm:grid-cols-3">
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-400">Color / Brand / Fabric</label>
                                    <input name="items[${idx}][color_brand]" data-color-brand type="text"
                                           value="${escapeHtml(data.color_brand ?? '')}"
                                           placeholder="e.g., Navy / Raymond"
                                           class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-2.5 py-1.5 text-xs text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-400">Pre-wash Stain / Damage Notes</label>
                                    <input name="items[${idx}][stain_notes]" data-stain-notes type="text"
                                           value="${escapeHtml(data.stain_notes ?? '')}"
                                           placeholder="e.g., Tea stain on lapel"
                                           class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-2.5 py-1.5 text-xs text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-medium text-slate-400">Tailoring / Press Instructions</label>
                                    <input name="items[${idx}][instructions]" data-instructions type="text"
                                           value="${escapeHtml(data.instructions ?? '')}"
                                           placeholder="e.g., Cutaway collar, medium starch"
                                           class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-2.5 py-1.5 text-xs text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none">
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-800/80 bg-slate-950/60 px-3 py-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-[11px] font-medium text-slate-400">Photos (Max 4):</span>
                                    <select name="items[${idx}][photo_type]" data-photo-type
                                            class="rounded border border-slate-700 bg-slate-900 px-2 py-1 text-[11px] text-slate-200 focus:border-emerald-500 focus:outline-none">
                                        <option value="stain_before" ${initialPhotoType === 'stain_before' ? 'selected' : ''}>Stain / Pre-check</option>
                                        <option value="fabric" ${initialPhotoType === 'fabric' ? 'selected' : ''}>Fabric Sample</option>
                                        <option value="design" ${initialPhotoType === 'design' ? 'selected' : ''}>Design Reference</option>
                                        <option value="finished" ${initialPhotoType === 'finished' ? 'selected' : ''}>Finished</option>
                                    </select>
                                    <label class="cursor-pointer rounded border border-slate-700 bg-slate-900 px-2.5 py-1 text-[11px] font-medium text-slate-200 hover:border-emerald-500/50 hover:text-emerald-300">
                                        <span>Choose Images</span>
                                        <input name="items[${idx}][photos][]" data-photos type="file" accept="image/*" multiple class="sr-only">
                                    </label>
                                    <span data-photo-count class="text-[11px] text-slate-500">No files</span>
                                </div>
                                <div data-photo-previews class="flex flex-wrap gap-1.5"></div>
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
                    typePill.className = `rounded border px-1 py-0 text-[9px] font-medium ${serviceTypeBadges[typeVal] || 'bg-slate-800 text-slate-300 border-slate-700'}`;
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

                photosInput.addEventListener('change', () => {
                    const previewBox = tbody.querySelector('[data-photo-previews]');
                    const countLabel = tbody.querySelector('[data-photo-count]');
                    previewBox.innerHTML = '';
                    const files = Array.from(photosInput.files || []);
                    if (files.length > 4) {
                        countLabel.textContent = `${files.length} selected (max 4 allowed!)`;
                        countLabel.className = 'text-[11px] font-medium text-rose-400';
                    } else if (files.length === 0) {
                        countLabel.textContent = 'No files';
                        countLabel.className = 'text-[11px] text-slate-500';
                    } else {
                        countLabel.textContent = `${files.length} image${files.length > 1 ? 's' : ''}`;
                        countLabel.className = 'text-[11px] font-medium text-emerald-400';
                    }

                    files.slice(0, 4).forEach((file) => {
                        const reader = new FileReader();
                        reader.onload = (ev) => {
                            const img = document.createElement('img');
                            img.src = ev.target?.result;
                            img.alt = file.name;
                            img.className = 'h-9 w-9 rounded border border-slate-700 object-cover';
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

            // Event bindings
            modeExistingBtn.addEventListener('click', () => setCustomerMode(false));
            modeWalkinBtn.addEventListener('click', () => setCustomerMode(true));

            customerSearch.addEventListener('input', filterCustomerSelect);
            clearCustomerSearch.addEventListener('click', () => {
                customerSearch.value = '';
                filterCustomerSelect();
            });

            customerSelect.addEventListener('change', () => {
                updateSelectedCustomerCard();
                refreshAllMeasurementSelects();
            });

            // Delivery quick presets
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

            // Urgent mode toggle
            urgentCheckbox.addEventListener('change', () => {
                const isUrgent = urgentCheckbox.checked;
                headerUrgentBadge.classList.toggle('hidden', !isUrgent);
                headerUrgentBadge.classList.toggle('inline-flex', isUrgent);
                urgentStatusPill.textContent = isUrgent ? 'EXPRESS ON' : 'STANDARD';
                urgentStatusPill.className = isUrgent
                    ? 'rounded-full px-2.5 py-0.5 text-xs font-semibold bg-amber-500/20 text-amber-300'
                    : 'rounded-full px-2.5 py-0.5 text-xs font-semibold bg-slate-800 text-slate-400';

                itemsTable.querySelectorAll('[data-item-row]').forEach((row) => {
                    const sel = row.querySelector('[data-service]');
                    const opt = sel.options[sel.selectedIndex];
                    if (opt && opt.value) {
                        row.querySelector('[data-unit]').value = isUrgent ? opt.dataset.urgent : opt.dataset.base;
                    }
                    // Refresh displayed option prices inside dropdown
                    const currentVal = sel.value;
                    sel.innerHTML = buildServiceOptionsHtml(currentVal);
                });

                renderQuickCatalog();
                recalculate();
            });

            // Catalog filter & quick-add click
            document.querySelectorAll('.catalog-tab').forEach((tab) => {
                tab.addEventListener('click', () => {
                    activeTypeFilter = tab.dataset.typeFilter || 'all';
                    document.querySelectorAll('.catalog-tab').forEach((t) => {
                        t.className = t === tab
                            ? 'catalog-tab rounded-lg bg-emerald-500 px-2.5 py-1 text-xs font-semibold text-slate-950'
                            : 'catalog-tab rounded-lg bg-slate-800 px-2.5 py-1 text-xs font-medium text-slate-300 hover:bg-slate-700';
                    });
                    renderQuickCatalog();
                });
            });

            if (catalogSearchInput) {
                catalogSearchInput.addEventListener('input', renderQuickCatalog);
            }

            if (quickServiceGrid) {
                quickServiceGrid.addEventListener('click', (e) => {
                    const btn = e.target.closest('[data-quick-service]');
                    if (!btn) {
                        return;
                    }
                    const serviceId = btn.dataset.quickService;
                    const svc = services.find((s) => String(s.id) === String(serviceId));
                    if (!svc) {
                        return;
                    }
                    const existingRows = itemsTable.querySelectorAll('[data-item-row]');
                    let targetRow = null;
                    if (existingRows.length === 1) {
                        const onlyRow = existingRows[0];
                        const hasSvc = Boolean(onlyRow.querySelector('[data-service]')?.value);
                        const hasGarment = Boolean(onlyRow.querySelector('[data-garment]')?.value.trim());
                        const unitVal = parseFloat(onlyRow.querySelector('[data-unit]')?.value || '0');
                        if (!hasSvc && !hasGarment && unitVal === 0) {
                            targetRow = onlyRow;
                        }
                    }

                    if (targetRow) {
                        targetRow.querySelector('[data-service]').value = String(svc.id);
                        targetRow.querySelector('[data-service]').dispatchEvent(new Event('change'));
                        targetRow.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    } else {
                        const newRow = addRow({
                            service_id: svc.id,
                            service_type: svc.service_type,
                            garment_name: svc.name,
                            quantity: 1,
                            unit_price: urgentCheckbox.checked ? svc.urgent_price : svc.base_price,
                            addon_price: 0,
                        });
                        newRow.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                });
            }

            // GST & Payment quick presets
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

            // Double-submit guard
            form.addEventListener('submit', () => {
                submitBtn.disabled = true;
                submitBtnText.textContent = 'Booking Order...';
            });

            // Initialize page state
            setCustomerMode(isWalkInMode);
            renderQuickCatalog();

            if (Array.isArray(oldItems) && oldItems.length > 0) {
                oldItems.forEach((item) => addRow(item));
            } else {
                addRow();
            }
        })();
    </script>
@endsection
