@extends('layouts.app')

@section('title', 'Deliveries & Pickup Desk')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Deliveries &amp; Pickup Desk</h1>
            <p class="mt-1 text-sm text-slate-500">Collect remaining balance and hand over ready-for-delivery orders.</p>
        </div>
        <form method="GET" action="{{ route('deliveries.index') }}" class="flex gap-2">
            <input type="text" name="q" value="{{ $search }}" placeholder="Order #, customer, phone..."
                   class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
            <button type="submit" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:border-blue-500">
                Filter
            </button>
        </form>
    </div>

    <div class="mt-8 grid gap-8 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            <h2 class="text-lg font-semibold text-slate-900">Ready for Delivery ({{ $readyOrders->count() }})</h2>
            @forelse ($readyOrders as $order)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('orders.show', $order) }}" class="font-mono text-base font-bold text-blue-600 hover:underline">
                                    {{ $order->order_number }}
                                </a>
                                @if ($order->rack_location)
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-mono text-xs font-semibold text-slate-700">
                                        Rack: {{ $order->rack_location }}
                                    </span>
                                @endif
                                @if ($order->is_urgent)
                                    <span class="rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-semibold text-rose-700">Urgent</span>
                                @endif
                            </div>
                            <div class="mt-1 text-sm font-medium text-slate-900">
                                {{ $order->customer?->name }} • <span class="font-mono text-slate-600">{{ $order->customer?->phone }}</span>
                            </div>
                            @if ($order->customer?->address)
                                <div class="mt-0.5 text-xs text-slate-500">{{ $order->customer->address }}</div>
                            @endif
                            <div class="mt-1 text-xs text-slate-500">
                                {{ $order->items->count() }} item(s) • Due Date: {{ $order->delivery_date?->format('d M Y') ?? '-' }}
                            </div>
                        </div>

                        <div class="text-right">
                            <div class="text-xs uppercase tracking-wider text-slate-500">Balance Due</div>
                            <div class="mt-0.5 font-mono text-lg font-bold {{ (float) $order->balance_amount > 0 ? 'text-amber-700' : 'text-emerald-700' }}">
                                {{ $company->currency }} {{ number_format((float) $order->balance_amount, 2) }}
                            </div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('deliveries.complete', $order) }}" class="mt-4 grid gap-2.5 border-t border-slate-100 pt-4 sm:grid-cols-4">
                        @csrf
                        @if ((float) $order->balance_amount > 0 && auth()->user()?->can('payments.collect'))
                            <div>
                                <label class="block text-[11px] font-medium text-slate-500">Collect ({{ $company->currency }})</label>
                                <input type="number" step="0.01" min="0" max="{{ $order->balance_amount }}"
                                       name="collect_amount" value="{{ $order->balance_amount }}"
                                       class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs text-slate-900">
                            </div>
                            <div>
                                <label class="block text-[11px] font-medium text-slate-500">Mode</label>
                                <select name="payment_mode" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900">
                                    <option value="cash">Cash</option>
                                    <option value="upi">UPI / QR</option>
                                    <option value="card">Card</option>
                                    <option value="bank">Bank</option>
                                </select>
                            </div>
                        @endif
                        <div class="{{ (float) $order->balance_amount > 0 && auth()->user()?->can('payments.collect') ? '' : 'sm:col-span-3' }}">
                            <label class="block text-[11px] font-medium text-slate-500">Delivery Note</label>
                            <input type="text" name="notes" placeholder="Delivered to customer"
                                   class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900">
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="w-full rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700">
                                Mark Delivered
                            </button>
                        </div>
                    </form>
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-200 p-8 text-center text-sm text-slate-500">
                    No orders waiting for delivery right now.
                </div>
            @endforelse
        </div>

        <div class="space-y-4">
            <h2 class="text-lg font-semibold text-slate-900">Delivered Today ({{ $deliveredToday->count() }})</h2>
            <div class="space-y-2.5">
                @forelse ($deliveredToday as $delivered)
                    <div class="rounded-xl border border-slate-200 bg-white p-4 text-xs shadow-xs">
                        <div class="flex items-center justify-between">
                            <a href="{{ route('orders.show', $delivered) }}" class="font-mono font-bold text-blue-600 hover:underline">
                                {{ $delivered->order_number }}
                            </a>
                            <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700">Delivered</span>
                        </div>
                        <div class="mt-1 font-medium text-slate-900">{{ $delivered->customer?->name }}</div>
                        <div class="mt-0.5 text-slate-500">
                            {{ $delivered->updated_at?->format('h:i A') }} • Balance: <span class="font-mono">{{ number_format((float) $delivered->balance_amount, 2) }}</span>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No deliveries completed today yet.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
