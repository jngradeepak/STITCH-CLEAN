@extends('layouts.app')

@section('title', $order->order_number)

@section('content')
    @php
        $statusEnum = $order->statusEnum();
        $whatsappMessage = urlencode(
            "Hello {$order->customer?->name}, your order {$order->order_number} at {$company->name} is currently {$statusEnum->label()}. "
            . "Total: {$company->currency} " . number_format((float) $order->total_amount, 2)
            . ", Balance Due: {$company->currency} " . number_format((float) $order->balance_amount, 2)
            . ($order->delivery_date ? ", Delivery: {$order->delivery_date->format('d M Y')}" : '')
        );
        $whatsappPhone = preg_replace('/\D+/', '', (string) $order->customer?->phone);
    @endphp

    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-800 pb-6">
        <div>
            <a href="{{ route('orders.index') }}" class="text-sm text-slate-400 hover:text-white">&larr; Back to Orders</a>
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <h1 class="font-mono text-2xl font-bold text-white">{{ $order->order_number }}</h1>
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $statusEnum->badgeClasses() }}">
                    {{ $statusEnum->label() }}
                </span>
                @if ($order->rack_location)
                    <span class="rounded-full bg-slate-800 px-3 py-1 font-mono text-xs text-slate-200">
                        Rack: {{ $order->rack_location }}
                    </span>
                @endif
            </div>
            <p class="mt-1 text-sm text-slate-300">
                Customer: <a href="{{ route('customers.show', $order->customer) }}" class="font-medium text-emerald-400 hover:underline">{{ $order->customer?->name }}</a>
                (<span class="font-mono">{{ $order->customer?->phone }}</span>)
                • Delivery: {{ $order->delivery_date?->format('d M Y') ?? '-' }}
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('orders.tags.print', $order) }}" target="_blank"
               class="rounded-lg border border-slate-700 px-3.5 py-2 text-xs font-medium text-slate-200 hover:bg-slate-800">
                Print Tags (QR + Barcode)
            </a>
            <a href="{{ route('orders.receipt.thermal', ['order' => $order, 'width' => '80mm']) }}" target="_blank"
               class="rounded-lg border border-slate-700 px-3.5 py-2 text-xs font-medium text-slate-200 hover:bg-slate-800">
                Thermal Receipt (80mm)
            </a>
            <a href="{{ route('orders.receipt.pdf', ['order' => $order, 'format' => 'a4']) }}" target="_blank"
               class="rounded-lg border border-slate-700 px-3.5 py-2 text-xs font-medium text-slate-200 hover:bg-slate-800">
                A4 Invoice PDF
            </a>
            @if (!empty($whatsappEnUrl))
                <a href="{{ $whatsappEnUrl }}" target="_blank"
                   class="rounded-lg bg-emerald-500 px-3.5 py-2 text-xs font-semibold text-slate-950 hover:bg-emerald-400">
                    WhatsApp (EN)
                </a>
            @endif
            @if (!empty($whatsappHiUrl))
                <a href="{{ $whatsappHiUrl }}" target="_blank"
                   class="rounded-lg border border-emerald-500/40 bg-emerald-500/15 px-3.5 py-2 text-xs font-semibold text-emerald-300 hover:bg-emerald-500/25">
                    WhatsApp (Hinglish)
                </a>
            @endif
        </div>
    </div>

    <div class="mt-8 grid gap-8 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Items & Garment Tags --}}
            <div class="space-y-3">
                <h2 class="text-lg font-semibold text-white">Garment Items &amp; Tag Codes</h2>
                @foreach ($order->items as $item)
                    <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="font-mono text-xs font-bold text-emerald-400">{{ $item->item_tag_code }}</span>
                                <span class="ml-2 font-semibold text-white">{{ $item->garment_name }}</span>
                                <span class="ml-2 rounded bg-slate-800 px-2 py-0.5 text-xs text-slate-300">{{ str_replace('_', ' ', ucfirst($item->service_type)) }}</span>
                            </div>
                            <div class="font-mono text-sm font-semibold text-white">
                                {{ $item->quantity }} x {{ number_format((float) $item->unit_price + (float) $item->addon_price, 2) }} = {{ number_format((float) $item->total_price, 2) }}
                            </div>
                        </div>

                        @if ($item->stain_notes || $item->instructions)
                            <div class="mt-2 text-xs text-slate-300">
                                @if ($item->stain_notes) <span class="text-amber-300">Stain/Condition:</span> {{ $item->stain_notes }} @endif
                                @if ($item->instructions) • <span class="text-slate-400">Instructions:</span> {{ $item->instructions }} @endif
                            </div>
                        @endif

                        @if (!empty($item->measurement_snapshot_json['values']))
                            <div class="mt-3 flex flex-wrap gap-2">
                                @foreach ($item->measurement_snapshot_json['values'] as $field => $val)
                                    <span class="rounded border border-slate-800 bg-slate-950 px-2 py-0.5 text-xs text-slate-300">
                                        {{ $field }}: <strong class="font-mono text-white">{{ $val }}</strong>
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Payment History --}}
            <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-5">
                <h2 class="text-base font-semibold text-white">Payment Ledger</h2>
                <div class="mt-3 space-y-2 text-sm">
                    @forelse ($order->payments as $payment)
                        <div class="flex items-center justify-between rounded-lg border border-slate-800 bg-slate-950/60 px-3 py-2">
                            <div>
                                <span class="font-medium text-white">{{ ucfirst($payment->payment_type) }}</span>
                                <span class="ml-2 text-xs uppercase text-slate-400">{{ $payment->payment_mode }}</span>
                            </div>
                            <div class="font-mono text-emerald-300">{{ number_format((float) $payment->amount, 2) }}</div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">No payments recorded yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Right Column: Totals, Collect Balance & Update Status --}}
        <div class="space-y-6">
            <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5 text-sm">
                <h2 class="text-base font-semibold text-white">Invoice Summary</h2>
                <div class="mt-4 space-y-2">
                    <div class="flex justify-between text-slate-300"><span>Subtotal</span><span class="font-mono">{{ number_format((float) $order->subtotal, 2) }}</span></div>
                    <div class="flex justify-between text-slate-300"><span>Discount</span><span class="font-mono">-{{ number_format((float) $order->discount, 2) }}</span></div>
                    <div class="flex justify-between text-slate-300"><span>Tax</span><span class="font-mono">{{ number_format((float) $order->tax_amount, 2) }}</span></div>
                    <div class="flex justify-between border-t border-slate-800 pt-2 font-bold text-white"><span>Total</span><span class="font-mono">{{ number_format((float) $order->total_amount, 2) }}</span></div>
                    <div class="flex justify-between text-emerald-400"><span>Paid</span><span class="font-mono">{{ number_format((float) $order->paid_amount, 2) }}</span></div>
                    <div class="flex justify-between text-amber-300 font-semibold"><span>Balance Due</span><span class="font-mono">{{ number_format((float) $order->balance_amount, 2) }}</span></div>
                </div>

                @if ((float) $order->balance_amount > 0 && auth()->user()?->can('payments.collect'))
                    <form method="POST" action="{{ route('orders.payments.store', $order) }}" class="mt-5 space-y-3 border-t border-slate-800 pt-4">
                        @csrf
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400">Collect Balance</h3>
                        <input name="amount" type="number" step="0.01" min="0.01" max="{{ $order->balance_amount }}" value="{{ $order->balance_amount }}" required
                               class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 font-mono text-sm text-white">
                        <select name="payment_mode" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                            <option value="cash">Cash</option>
                            <option value="upi">UPI / QR</option>
                            <option value="card">Card</option>
                            <option value="bank">Bank</option>
                        </select>
                        <button type="submit" class="w-full rounded-lg bg-emerald-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-emerald-400">
                            Record Payment
                        </button>
                    </form>
                @endif
            </div>

            @can('orders.update_status')
                <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-5">
                    <h2 class="text-base font-semibold text-white">Update Stage / Rack</h2>
                    <form method="POST" action="{{ route('orders.status.update', $order) }}" class="mt-4 space-y-3">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected($order->status === $status->value)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                        <input name="rack_location" type="text" value="{{ $order->rack_location }}" placeholder="Rack / Bin (e.g., A-14)"
                               class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                        <input name="notes" type="text" placeholder="Stage update note (optional)"
                               class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                        <button type="submit" class="w-full rounded-lg border border-slate-700 px-4 py-2 text-sm font-medium text-slate-200 hover:bg-slate-800">
                            Update Status
                        </button>
                    </form>
                </div>
            @endcan
        </div>
    </div>
@endsection
