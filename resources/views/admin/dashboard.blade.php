@extends('layouts.app')

@section('title', __('Platform Overview') . ' — ' . __('Super Admin'))

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ __('Platform Overview') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('Manage SaaS shop tenants, subscription plans, and platform revenue.') }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.tenants.index') }}" class="rounded-lg bg-blue-950 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-900">
                {{ __('Manage Shops') }}
            </a>
            <a href="{{ route('admin.plans.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                {{ __('Manage Plans') }}
            </a>
        </div>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">{{ __('Total Shops') }}</div>
            <div class="mt-2 font-mono text-3xl font-bold text-slate-900">{{ $totalShops }}</div>
            <div class="mt-1 text-xs text-slate-500">{{ $activeShops }} {{ __('active') }} • {{ $suspendedShops }} {{ __('suspended') }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">{{ __('Active / Trial Plans') }}</div>
            <div class="mt-2 font-mono text-3xl font-bold text-blue-600">{{ $activeSubscriptions }}</div>
            <div class="mt-1 text-xs text-slate-500">{{ __('Across registered shops') }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">{{ __('Platform Orders') }}</div>
            <div class="mt-2 font-mono text-3xl font-bold text-slate-900">{{ $totalOrders }}</div>
            <div class="mt-1 text-xs text-slate-500">{{ __('Total orders booked') }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">{{ __('SaaS Revenue') }} ({{ $saasCurrency }})</div>
            <div class="mt-2 font-mono text-2xl font-bold text-emerald-600">{{ $primaryRevenueFormatted }}</div>
            @if ($otherRevenues !== [])
                <div class="mt-1 font-mono text-xs text-slate-500">
                    @foreach ($otherRevenues as $code => $amount)
                        + {{ $settingsService->formatSaasPrice($amount, $code) }} {{ $code }}@if (! $loop->last) • @endif
                    @endforeach
                </div>
            @else
                <div class="mt-1 text-xs text-slate-500">{{ __('Captured subscription payments') }}</div>
            @endif
        </div>
    </div>

    <div class="mt-8 grid gap-8 lg:grid-cols-2">
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="flex items-center justify-between border-b border-slate-200 bg-blue-50/50 px-5 py-3">
                <h2 class="text-base font-semibold text-slate-900">{{ __('Recent Shops') }}</h2>
                <a href="{{ route('admin.tenants.index') }}" class="text-xs font-medium text-blue-600 hover:underline">{{ __('View All') }}</a>
            </div>
            <div class="divide-y divide-slate-200">
                @forelse ($recentShops as $shop)
                    <div class="flex items-center justify-between px-5 py-3 text-sm">
                        <div>
                            <div class="font-medium text-slate-900">{{ $shop->name }}</div>
                            <div class="text-xs text-slate-500">
                                {{ $shop->branches_count }} branch(es) • {{ $shop->orders_count }} orders •
                                {{ $shop->activeSubscription?->plan?->name ?? 'No Plan' }}
                            </div>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $shop->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                            {{ ucfirst($shop->status) }}
                        </span>
                    </div>
                @empty
                    <div class="px-5 py-6 text-center text-sm text-slate-500">No shops registered yet.</div>
                @endforelse
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="flex items-center justify-between border-b border-slate-200 bg-blue-50/50 px-5 py-3">
                <h2 class="text-base font-semibold text-slate-900">{{ __('Recent SaaS Payments') }}</h2>
                <a href="{{ route('admin.payments.index') }}" class="text-xs font-medium text-blue-600 hover:underline">{{ __('View All') }}</a>
            </div>
            <div class="divide-y divide-slate-200">
                @forelse ($recentPayments as $payment)
                    <div class="flex items-center justify-between px-5 py-3 text-sm">
                        <div>
                            <div class="font-medium text-slate-900">{{ $payment->company?->name ?? 'Shop' }}</div>
                            <div class="text-xs text-slate-500">
                                {{ $payment->subscription?->plan?->name ?? 'Plan' }} •
                                <span class="uppercase">{{ $payment->gateway }}</span> •
                                <span class="font-mono">{{ $payment->transaction_id }}</span>
                            </div>
                        </div>
                        <div class="font-mono font-semibold text-blue-700">
                            {{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-6 text-center text-sm text-slate-500">No SaaS payments captured yet.</div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
