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

    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-6">
        <div>
            <a href="{{ route('orders.index') }}" class="text-sm text-slate-500 hover:text-slate-900">&larr; {{ __('Back to Orders') }}</a>
            <div class="mt-2 flex flex-wrap items-center gap-3">
                <h1 class="font-mono text-2xl font-bold text-slate-900">{{ $order->order_number }}</h1>
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $statusEnum->badgeClasses() }}">
                    {{ $statusEnum->label() }}
                </span>
                @if ($order->rack_location)
                    <span class="rounded-full bg-slate-100 px-3 py-1 font-mono text-xs text-slate-700">
                        Rack: {{ $order->rack_location }}
                    </span>
                @endif
            </div>
            <p class="mt-1 text-sm text-slate-600">
                {{ __('Customer:') }} <a href="{{ route('customers.show', $order->customer) }}" class="font-medium text-blue-600 hover:underline">{{ $order->customer?->name }}</a>
                (<span class="font-mono">{{ $order->customer?->phone }}</span>)
                • {{ __('Delivery:') }} {{ $order->delivery_date?->format('d M Y') ?? '-' }}
            </p>
        </div>

        <div class="flex items-center gap-2">
            <details class="relative" data-topbar-dropdown>
                <summary class="inline-flex cursor-pointer list-none items-center gap-2 rounded-lg bg-blue-950 px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-blue-900">
                    <span>{{ __('Order Actions') }}</span>
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </summary>

                <div class="absolute right-0 z-40 mt-2 w-64 rounded-xl border border-slate-200 bg-white py-1.5 text-left shadow-xl">
                    @if (auth()->user()?->can('orders.create') || auth()->user()?->can('orders.update_status'))
                        <a href="{{ route('orders.edit', $order) }}"
                           class="block px-4 py-2 text-xs font-semibold text-blue-700 hover:bg-blue-50">
                            {{ __('Edit Order') }}
                        </a>
                    @endif
                    <a href="{{ route('orders.tags.print', $order) }}" target="_blank"
                       class="block px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                        {{ __('Print Tags (QR + Barcode)') }}
                    </a>
                    <a href="{{ route('orders.receipt.thermal', ['order' => $order, 'width' => '80mm']) }}" target="_blank"
                       class="block px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                        {{ __('Thermal Receipt (80mm)') }}
                    </a>
                    <a href="{{ route('orders.receipt.pdf', ['order' => $order, 'format' => 'a4']) }}" target="_blank"
                       class="block px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                        {{ __('A4 Invoice PDF') }}
                    </a>

                    <div class="my-1 border-t border-slate-100"></div>

                    @if (!empty($whatsappEnUrl))
                        <a href="{{ $whatsappEnUrl }}" target="_blank"
                           class="block px-4 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">
                            {{ __('WhatsApp (EN)') }}
                        </a>
                    @endif
                    <a href="{{ $order->trackingUrl() }}" target="_blank"
                       class="block px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                        {{ __('Customer Track Link') }}
                    </a>

                    @can('orders.delete')
                        <div class="my-1 border-t border-slate-100"></div>
                        <form method="POST" action="{{ route('orders.destroy', $order) }}"
                              onsubmit="return confirm('Delete order {{ $order->order_number }}? This cannot be undone.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="block w-full px-4 py-2 text-left text-xs font-semibold text-rose-700 hover:bg-rose-50">
                                Delete Order
                            </button>
                        </form>
                    @endcan
                </div>
            </details>
        </div>
    </div>

    <div class="mt-8 grid gap-8 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Items & Garment Tags --}}
            <div class="space-y-3">
                <h2 class="text-lg font-semibold text-slate-900">Garment Items &amp; Tag Codes</h2>
                @foreach ($order->items as $item)
                    <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="font-mono text-xs font-bold text-blue-600">{{ $item->item_tag_code }}</span>
                                <span class="ml-2 font-semibold text-slate-900">{{ $item->garment_name }}</span>
                                <span class="ml-2 rounded bg-slate-100 px-2 py-0.5 text-xs text-slate-600">{{ str_replace('_', ' ', ucfirst($item->service_type)) }}</span>
                            </div>
                            <div class="font-mono text-sm font-semibold text-slate-900">
                                {{ $item->quantity }} x {{ number_format((float) $item->unit_price + (float) $item->addon_price, 2) }} = {{ number_format((float) $item->total_price, 2) }}
                            </div>
                        </div>

                        @if ($item->stain_notes || $item->instructions)
                            <div class="mt-2 text-xs text-slate-600">
                                @if ($item->stain_notes) <span class="text-amber-700">Stain/Condition:</span> {{ $item->stain_notes }} @endif
                                @if ($item->instructions) • <span class="text-slate-500">Instructions:</span> {{ $item->instructions }} @endif
                            </div>
                        @endif

                        @if (!empty($item->measurement_snapshot_json['values']))
                            <div class="mt-3 flex flex-wrap gap-2">
                                @foreach ($item->measurement_snapshot_json['values'] as $field => $val)
                                    <span class="rounded border border-slate-200 bg-white px-2 py-0.5 text-xs text-slate-600">
                                        {{ $field }}: <strong class="font-mono text-slate-900">{{ $val }}</strong>
                                    </span>
                                @endforeach
                            </div>
                        @endif

                        @if ($item->photos->isNotEmpty())
                            <div class="mt-3 border-t border-slate-100 pt-3">
                                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Garment &amp; Condition Photos</div>
                                <div class="mt-2 flex flex-wrap gap-2.5">
                                    @foreach ($item->photos as $photo)
                                        <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($photo->file_path) }}"
                                           target="_blank"
                                           class="group relative block overflow-hidden rounded-lg border border-slate-200 bg-slate-50">
                                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($photo->file_path) }}"
                                                 alt="{{ $photo->photo_type }}"
                                                 class="h-16 w-16 object-cover transition group-hover:scale-105">
                                            <span class="block bg-slate-900/75 px-1.5 py-0.5 text-center text-[10px] font-medium text-white">
                                                {{ str_replace('_', ' ', ucfirst($photo->photo_type)) }}
                                            </span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Status History --}}
            <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-5">
                <h2 class="text-base font-semibold text-slate-900">Status Timeline</h2>
                <div class="mt-3 space-y-2 text-xs">
                    @forelse ($order->statusLogs as $log)
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                            <div>
                                <span class="font-semibold text-slate-900">{{ str_replace('_', ' ', ucfirst($log->to_status)) }}</span>
                                @if ($log->notes)
                                    <span class="ml-2 text-slate-600">• {{ $log->notes }}</span>
                                @endif
                            </div>
                            <div class="text-slate-500">
                                {{ $log->changedBy?->name ?? 'System' }} • {{ $log->created_at?->format('d M Y, h:i A') }}
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">No status history recorded.</p>
                    @endforelse
                </div>
            </div>

            {{-- Payment History --}}
            <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-5">
                <h2 class="text-base font-semibold text-slate-900">Payment Ledger</h2>
                <div class="mt-3 space-y-2 text-sm">
                    @forelse ($order->payments as $payment)
                        <div class="flex items-center justify-between rounded-lg border border-slate-200 bg-blue-50/50 px-3 py-2">
                            <div>
                                <span class="font-medium text-slate-900">{{ ucfirst($payment->payment_type) }}</span>
                                <span class="ml-2 text-xs uppercase text-slate-500">{{ $payment->payment_mode }}</span>
                            </div>
                            <div class="font-mono text-blue-700">{{ number_format((float) $payment->amount, 2) }}</div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">No payments recorded yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Right Column: Totals, Collect Balance & Update Status --}}
        <div class="space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-5 text-sm">
                <h2 class="text-base font-semibold text-slate-900">Invoice Summary</h2>
                <div class="mt-4 space-y-2">
                    <div class="flex justify-between text-slate-600"><span>Subtotal</span><span class="font-mono">{{ number_format((float) $order->subtotal, 2) }}</span></div>
                    <div class="flex justify-between text-slate-600"><span>Discount</span><span class="font-mono">-{{ number_format((float) $order->discount, 2) }}</span></div>
                    <div class="flex justify-between text-slate-600"><span>{{ $company->taxEnabled() ? $company->taxLabel() : __('Tax') }}</span><span class="font-mono">{{ number_format((float) $order->tax_amount, 2) }}</span></div>
                    <div class="flex justify-between border-t border-slate-200 pt-2 font-bold text-slate-900"><span>Total</span><span class="font-mono">{{ number_format((float) $order->total_amount, 2) }}</span></div>
                    <div class="flex justify-between text-blue-600"><span>Paid</span><span class="font-mono">{{ number_format((float) $order->paid_amount, 2) }}</span></div>
                    <div class="flex justify-between text-amber-700 font-semibold"><span>Balance Due</span><span class="font-mono">{{ number_format((float) $order->balance_amount, 2) }}</span></div>
                </div>

                @if ((float) $order->balance_amount > 0 && auth()->user()?->can('payments.collect'))
                    <form method="POST" action="{{ route('orders.payments.store', $order) }}" class="mt-5 space-y-3 border-t border-slate-200 pt-4">
                        @csrf
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Collect Balance</h3>
                        <input name="amount" type="number" step="0.01" min="0.01" max="{{ $order->balance_amount }}" value="{{ $order->balance_amount }}" required
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900">
                        <select name="payment_mode" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                            <option value="cash">Cash</option>
                            <option value="upi">UPI / QR</option>
                            <option value="card">Card</option>
                            <option value="bank">Bank</option>
                        </select>
                        <button type="submit" class="w-full rounded-lg bg-blue-950 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-900">
                            Record Payment
                        </button>
                    </form>
                @endif
            </div>

            @can('orders.update_status')
                <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-5">
                    <h2 class="text-base font-semibold text-slate-900">Update Stage / Rack</h2>
                    <form method="POST" action="{{ route('orders.status.update', $order) }}" class="mt-4 space-y-3">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected($order->status === $status->value)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                        <input name="rack_location" type="text" value="{{ $order->rack_location }}" placeholder="Rack / Bin (e.g., A-14)"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                        <input name="notes" type="text" placeholder="Stage update note (optional)"
                               class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                        <button type="submit" class="w-full rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                            Update Status
                        </button>
                    </form>
                </div>
            @endcan
        </div>
    </div>
@endsection
