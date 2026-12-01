@extends('layouts.app')

@section('title', 'Counter POS — Book Order')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-800 pb-4">
        <div>
            <h1 class="text-2xl font-bold text-white">Counter POS</h1>
            <p class="mt-0.5 text-sm text-slate-400">Fast mixed booking for Tailoring, Alteration &amp; Dry Cleaning.</p>
        </div>
        <a href="{{ route('orders.index') }}" class="rounded-lg border border-slate-700 px-4 py-2 text-sm text-slate-200 hover:bg-slate-800">
            All Orders
        </a>
    </div>

    <form method="POST" action="{{ route('pos.store') }}" enctype="multipart/form-data" class="mt-6 grid gap-8 lg:grid-cols-3">
        @csrf
        <div class="space-y-6 lg:col-span-2">
            {{-- Customer Selection / Quick Entry --}}
            <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-5">
                <h2 class="text-base font-semibold text-white">1. Customer</h2>
                <div class="mt-3 grid gap-4 sm:grid-cols-3">
                    <div class="sm:col-span-3">
                        <label for="customer_id" class="block text-xs font-medium uppercase tracking-wider text-slate-400">Existing Customer (or leave blank for new)</label>
                        <select id="customer_id" name="customer_id"
                                class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                            <option value="">+ New Walk-in Customer</option>
                            @foreach ($customers as $c)
                                <option value="{{ $c->id }}" @selected(old('customer_id', $selectedCustomer?->id) == $c->id)>
                                    {{ $c->name }} — {{ $c->phone }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="customer_name" class="block text-xs text-slate-400">Walk-in Name</label>
                        <input id="customer_name" name="customer_name" type="text" value="{{ old('customer_name') }}"
                               placeholder="Customer Name"
                               class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label for="customer_phone" class="block text-xs text-slate-400">Walk-in Mobile</label>
                        <input id="customer_phone" name="customer_phone" type="text" value="{{ old('customer_phone') }}"
                               placeholder="9876543210"
                               class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label for="delivery_date" class="block text-xs text-slate-400">Delivery Date</label>
                        <input id="delivery_date" name="delivery_date" type="date"
                               value="{{ old('delivery_date', now()->addDays(4)->toDateString()) }}"
                               class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    </div>
                </div>
                <div class="mt-3 flex flex-wrap items-center gap-6">
                    <label class="flex items-center gap-2 text-sm text-amber-300">
                        <input id="is_urgent" type="checkbox" name="is_urgent" value="1" @checked(old('is_urgent'))
                               class="rounded border-slate-700 bg-slate-950">
                        Urgent / Express Order
                    </label>
                    <div class="flex items-center gap-2 text-sm text-slate-300">
                        <label for="trial_date" class="text-xs text-slate-400">Trial Date:</label>
                        <input id="trial_date" name="trial_date" type="date" value="{{ old('trial_date') }}"
                               class="rounded-lg border border-slate-700 bg-slate-950 px-2.5 py-1 text-xs text-white">
                    </div>
                </div>
            </div>

            {{-- Order Items Cart --}}
            <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-5">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold text-white">2. Garments &amp; Services</h2>
                    <button type="button" id="add-item-btn" class="rounded-lg border border-emerald-500/40 bg-emerald-500/10 px-3 py-1.5 text-xs font-semibold text-emerald-300 hover:bg-emerald-500/20">
                        + Add Item
                    </button>
                </div>

                <div id="items-container" class="mt-4 space-y-4"></div>
            </div>
        </div>

        {{-- Billing Summary --}}
        <div class="space-y-4">
            <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-6">
                <h2 class="text-base font-semibold text-white">3. Billing &amp; Payment</h2>

                <div class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between text-slate-300">
                        <span>Subtotal</span>
                        <span id="summary-subtotal" class="font-mono font-semibold text-white">0.00</span>
                    </div>
                    <div>
                        <label for="discount" class="block text-xs text-slate-400">Discount ({{ $company->currency }})</label>
                        <input id="discount" name="discount" type="number" step="0.01" min="0" value="{{ old('discount', 0) }}"
                               class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 font-mono text-sm text-white">
                    </div>
                    @if ($company->tax_mode === 'gst')
                        <div>
                            <label for="tax_rate" class="block text-xs text-slate-400">GST %</label>
                            <input id="tax_rate" name="tax_rate" type="number" step="0.01" min="0" value="{{ old('tax_rate', 5) }}"
                                   class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 font-mono text-sm text-white">
                        </div>
                    @endif
                    <div class="flex justify-between border-t border-slate-800 pt-3 text-base font-bold text-white">
                        <span>Total</span>
                        <span id="summary-total" class="font-mono text-emerald-400">0.00</span>
                    </div>
                    <div>
                        <label for="advance_amount" class="block text-xs text-slate-400">Advance Paid</label>
                        <input id="advance_amount" name="advance_amount" type="number" step="0.01" min="0" value="{{ old('advance_amount', 0) }}"
                               class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 font-mono text-sm text-white">
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="payment_mode" class="block text-xs text-slate-400">Mode</label>
                            <select id="payment_mode" name="payment_mode"
                                    class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                                <option value="cash">Cash</option>
                                <option value="upi">UPI / QR</option>
                                <option value="card">Card</option>
                                <option value="bank">Bank</option>
                            </select>
                        </div>
                        <div>
                            <label for="rack_location" class="block text-xs text-slate-400">Rack / Bin</label>
                            <input id="rack_location" name="rack_location" type="text" placeholder="R-12"
                                   class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                        </div>
                    </div>
                    <div class="flex justify-between border-t border-slate-800 pt-3 text-sm text-amber-300">
                        <span>Balance Due</span>
                        <span id="summary-balance" class="font-mono font-bold">0.00</span>
                    </div>
                </div>

                <button type="submit" class="mt-6 w-full rounded-xl bg-emerald-500 px-4 py-3 text-sm font-bold text-slate-950 hover:bg-emerald-400">
                    Book Order &amp; Generate Tags
                </button>
            </div>
        </div>
    </form>

    @php
        $servicesPayload = $services->map(fn ($s) => [
            'id' => $s->id,
            'name' => $s->name,
            'service_type' => $s->category?->service_type ?? 'tailoring',
            'base_price' => (float) $s->base_price,
            'urgent_price' => (float) $s->urgent_price,
        ])->values();

        $customerMeasurementsPayload = $customers->mapWithKeys(fn ($c) => [
            $c->id => $c->measurements->map(fn ($m) => [
                'id' => $m->id,
                'label' => ($m->template?->garment_name ?? 'Garment') . ' — ' . $m->profile_label,
            ])->values(),
        ]);
    @endphp

    <script>
        (function () {
            const services = @json($servicesPayload);
            const customerMeasurements = @json($customerMeasurementsPayload);
            const isGst = @json($company->tax_mode === 'gst');
            const itemsContainer = document.getElementById('items-container');
            const customerSelect = document.getElementById('customer_id');
            const urgentCheckbox = document.getElementById('is_urgent');
            const discountInput = document.getElementById('discount');
            const taxRateInput = document.getElementById('tax_rate');
            const advanceInput = document.getElementById('advance_amount');
            let itemIdx = 0;

            function recalculate() {
                let subtotal = 0;
                itemsContainer.querySelectorAll('[data-item-row]').forEach((row) => {
                    const qty = parseFloat(row.querySelector('[data-qty]').value || '1');
                    const unit = parseFloat(row.querySelector('[data-unit]').value || '0');
                    const addon = parseFloat(row.querySelector('[data-addon]').value || '0');
                    subtotal += (unit + addon) * qty;
                });

                const discount = Math.min(subtotal, Math.max(0, parseFloat(discountInput.value || '0')));
                const taxable = Math.max(0, subtotal - discount);
                const taxRate = isGst && taxRateInput ? parseFloat(taxRateInput.value || '0') : 0;
                const tax = taxable * (taxRate / 100);
                const total = taxable + tax;
                const advance = Math.min(total, Math.max(0, parseFloat(advanceInput.value || '0')));
                const balance = Math.max(0, total - advance);

                document.getElementById('summary-subtotal').textContent = subtotal.toFixed(2);
                document.getElementById('summary-total').textContent = total.toFixed(2);
                document.getElementById('summary-balance').textContent = balance.toFixed(2);
            }

            function measurementOptionsHtml() {
                const cid = customerSelect.value;
                const list = customerMeasurements[cid] || [];
                let html = '<option value="">No Saved Measurement</option>';
                list.forEach((m) => {
                    html += `<option value="${m.id}">${m.label}</option>`;
                });
                return html;
            }

            function addRow() {
                const idx = itemIdx++;
                const serviceOptions = services.map((s) =>
                    `<option value="${s.id}" data-type="${s.service_type}" data-base="${s.base_price}" data-urgent="${s.urgent_price}" data-name="${s.name}">${s.name} (${s.base_price})</option>`
                ).join('');

                const div = document.createElement('div');
                div.dataset.itemRow = '1';
                div.className = 'rounded-xl border border-slate-800 bg-slate-950/70 p-4 space-y-3';
                div.innerHTML = `
                    <div class="grid gap-3 sm:grid-cols-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs text-slate-400">Service</label>
                            <select name="items[${idx}][service_id]" data-service class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
                                <option value="">Custom Item</option>
                                ${serviceOptions}
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-slate-400">Qty</label>
                            <input name="items[${idx}][quantity]" data-qty type="number" min="1" value="1" required class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-white">
                        </div>
                        <div>
                            <label class="block text-xs text-slate-400">Rate</label>
                            <input name="items[${idx}][unit_price]" data-unit type="number" step="0.01" min="0" value="0" class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 font-mono text-sm text-white">
                        </div>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div>
                            <label class="block text-xs text-slate-400">Garment Label</label>
                            <input name="items[${idx}][garment_name]" data-garment type="text" placeholder="Shirt / Coat" class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 text-xs text-white">
                        </div>
                        <div>
                            <label class="block text-xs text-slate-400">Saved Measurement</label>
                            <select name="items[${idx}][customer_measurement_id]" data-measurement class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 text-xs text-white">
                                ${measurementOptionsHtml()}
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-slate-400">Add-on Charge</label>
                            <input name="items[${idx}][addon_price]" data-addon type="number" step="0.01" min="0" value="0" class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 font-mono text-xs text-white">
                        </div>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <input name="items[${idx}][stain_notes]" type="text" placeholder="Pre-wash stain / damage notes" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 text-xs text-white">
                        <input name="items[${idx}][instructions]" type="text" placeholder="Tailoring / press instructions" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 text-xs text-white">
                    </div>
                `;

                const serviceSelect = div.querySelector('[data-service]');
                const unitInput = div.querySelector('[data-unit]');
                const garmentInput = div.querySelector('[data-garment]');

                function syncServicePrice() {
                    const opt = serviceSelect.options[serviceSelect.selectedIndex];
                    if (opt && opt.value) {
                        unitInput.value = urgentCheckbox.checked ? opt.dataset.urgent : opt.dataset.base;
                        if (!garmentInput.value) garmentInput.value = opt.dataset.name;
                    }
                    recalculate();
                }

                serviceSelect.addEventListener('change', syncServicePrice);
                div.querySelectorAll('input').forEach((inp) => inp.addEventListener('input', recalculate));
                itemsContainer.appendChild(div);

                if (services.length > 0) {
                    serviceSelect.value = String(services[0].id);
                    syncServicePrice();
                } else {
                    recalculate();
                }
            }

            customerSelect.addEventListener('change', () => {
                const html = measurementOptionsHtml();
                itemsContainer.querySelectorAll('[data-measurement]').forEach((sel) => { sel.innerHTML = html; });
            });
            urgentCheckbox.addEventListener('change', () => {
                itemsContainer.querySelectorAll('[data-item-row]').forEach((row) => {
                    const sel = row.querySelector('[data-service]');
                    const opt = sel.options[sel.selectedIndex];
                    if (opt && opt.value) {
                        row.querySelector('[data-unit]').value = urgentCheckbox.checked ? opt.dataset.urgent : opt.dataset.base;
                    }
                });
                recalculate();
            });
            [discountInput, taxRateInput, advanceInput].filter(Boolean).forEach((el) => el.addEventListener('input', recalculate));
            document.getElementById('add-item-btn').addEventListener('click', addRow);
            addRow();
        })();
    </script>
@endsection
