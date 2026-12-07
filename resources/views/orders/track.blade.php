@extends('layouts.guest')

@section('title', 'Track Order ' . $order->order_number . ' — ' . ($company?->name ?? config('app.name', 'Stitch & Clean')))

@section('content')
    @php
        $statusEnum = $order->statusEnum();
        $stepValues = array_map(static fn ($s) => $s->value, $pipelineSteps);
        $currentIndex = array_search($statusEnum->value, $stepValues, true);
    @endphp

    <div class="space-y-6">
        <div class="border-b border-slate-200 pb-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wider text-blue-600">{{ $company?->name }}</div>
                    <h1 class="mt-1 font-mono text-xl font-bold text-slate-900">{{ $order->order_number }}</h1>
                </div>
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $statusEnum->badgeClasses() }}">
                    {{ $statusEnum->label() }}
                </span>
            </div>

            <div class="mt-2 text-xs text-slate-600">
                {{ __('Customer:') }} <span class="font-medium text-slate-900">{{ $order->customer?->name }}</span>
                @if ($order->delivery_date)
                    • {{ __('Delivery:') }} <span class="font-medium text-slate-900">{{ $order->delivery_date->format('d M Y') }}</span>
                @endif
                @if ($order->rack_location)
                    • {{ __('Rack:') }} <span class="font-mono font-semibold text-slate-900">{{ $order->rack_location }}</span>
                @endif
            </div>
        </div>

        @if (!in_array($statusEnum->value, ['cancelled', 'rework'], true))
            <div>
                <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Order Progress') }}</h2>
                <div class="mt-3 space-y-2">
                    @foreach ($pipelineSteps as $idx => $step)
                        @php
                            $completed = $currentIndex !== false && $idx <= $currentIndex;
                            $isCurrent = $currentIndex !== false && $idx === $currentIndex;
                        @endphp
                        <div class="flex items-center gap-3 text-xs">
                            <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[10px] font-bold {{ $completed ? 'bg-blue-950 text-white' : 'bg-slate-100 text-slate-400' }}">
                                {{ $completed ? '✓' : $idx + 1 }}
                            </span>
                            <span class="{{ $isCurrent ? 'font-bold text-blue-700' : ($completed ? 'font-medium text-slate-800' : 'text-slate-400') }}">
                                {{ $step->label() }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="border-t border-slate-200 pt-4">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('Garments') }} ({{ $order->items->count() }})</h2>
            <div class="mt-2.5 space-y-2">
                @foreach ($order->items as $item)
                    <div class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs">
                        <div>
                            <div class="font-semibold text-slate-900">{{ $item->garment_name }} (x{{ $item->quantity }})</div>
                            <div class="font-mono text-[11px] text-slate-500">{{ $item->item_tag_code }}</div>
                        </div>
                        <span class="rounded bg-white px-2 py-0.5 text-[11px] font-medium text-slate-700 ring-1 ring-slate-200">
                            {{ str_replace('_', ' ', ucfirst($item->status)) }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="rounded-xl border border-blue-100 bg-blue-50/60 p-4 text-xs">
            <div class="flex justify-between text-slate-600">
                <span>{{ __('Total Amount') }}</span>
                <span class="font-mono font-semibold text-slate-900">{{ $company?->currency }} {{ number_format((float) $order->total_amount, 2) }}</span>
            </div>
            <div class="mt-1 flex justify-between text-slate-600">
                <span>{{ __('Paid') }}</span>
                <span class="font-mono text-blue-700">{{ $company?->currency }} {{ number_format((float) $order->paid_amount, 2) }}</span>
            </div>
            <div class="mt-1.5 flex justify-between border-t border-blue-200 pt-1.5 font-bold text-slate-900">
                <span>{{ __('Balance Due') }}</span>
                <span class="font-mono {{ (float) $order->balance_amount > 0 ? 'text-amber-700' : 'text-emerald-700' }}">
                    {{ $company?->currency }} {{ number_format((float) $order->balance_amount, 2) }}
                </span>
            </div>
        </div>

        @if ($company?->phone)
            <div class="text-center text-xs text-slate-500">
                Questions? Contact {{ $company->name }} at <span class="font-mono font-medium text-slate-700">{{ $company->phone }}</span>
            </div>
        @endif
    </div>
@endsection
