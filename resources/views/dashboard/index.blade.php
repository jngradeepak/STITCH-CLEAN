@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-800 pb-6">
        <div>
            <h1 class="text-2xl font-bold text-white">{{ $company->name }}</h1>
            <p class="mt-1 text-sm text-slate-400">
                Active Branch: <span class="font-medium text-slate-200">{{ $activeBranch?->name ?? 'Main Branch' }}</span>
                • Invoice Prefix: <span class="font-mono text-slate-200">{{ $company->invoice_prefix }}</span>
            </p>
        </div>

        @if ($company->activeSubscription)
            <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-2 text-right">
                <div class="text-xs font-semibold uppercase tracking-wider text-emerald-300">
                    {{ $company->activeSubscription->plan?->name ?? 'Plan' }} ({{ ucfirst($company->activeSubscription->status) }})
                </div>
                <div class="text-xs text-slate-300">
                    Valid until {{ $company->activeSubscription->ends_at?->format('d M Y') ?? 'Unlimited' }}
                </div>
            </div>
        @endif
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-5">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-400">Active Orders</div>
            <div class="mt-2 text-3xl font-bold text-white">{{ $activeOrdersCount }}</div>
        </div>
        <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-5">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-400">Pending Balance ({{ $company->currency }})</div>
            <div class="mt-2 text-3xl font-bold text-amber-300">{{ number_format($dueBalanceTotal, 2) }}</div>
        </div>
        <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-5">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-400">Customers</div>
            <div class="mt-2 text-3xl font-bold text-white">{{ $customerCount }}</div>
        </div>
        <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-5">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-400">Staff &amp; Branches</div>
            <div class="mt-2 text-3xl font-bold text-white">{{ $staffCount }} <span class="text-base font-normal text-slate-400">/ {{ $branchCount }}</span></div>
        </div>
    </div>

    <div class="mt-8 rounded-2xl border border-slate-800 bg-slate-900/60 p-6">
        <h2 class="text-base font-semibold text-white">Quick Actions</h2>
        <div class="mt-4 flex flex-wrap gap-3">
            @can('orders.create')
                <a href="{{ route('pos.create') }}" class="rounded-lg bg-emerald-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-emerald-400">
                    + Book Order (POS)
                </a>
            @endcan
            @can('orders.view')
                <a href="{{ route('orders.index') }}" class="rounded-lg border border-slate-700 bg-slate-950 px-4 py-2 text-sm font-medium text-slate-200 hover:border-emerald-500/50">
                    View Orders
                </a>
            @endcan
            @can('customers.manage')
                <a href="{{ route('customers.create') }}" class="rounded-lg border border-slate-700 bg-slate-950 px-4 py-2 text-sm font-medium text-slate-200 hover:border-emerald-500/50">
                    + New Customer
                </a>
            @endcan
            @can('catalog.manage')
                <a href="{{ route('catalog.index') }}" class="rounded-lg border border-slate-700 bg-slate-950 px-4 py-2 text-sm font-medium text-slate-200 hover:border-emerald-500/50">
                    Service Catalog
                </a>
            @endcan
            @can('customers.view')
                <a href="{{ route('customers.index') }}" class="rounded-lg border border-slate-700 bg-slate-950 px-4 py-2 text-sm font-medium text-slate-200 hover:border-emerald-500/50">
                    Customer Directory
                </a>
            @endcan
            @can('measurements.manage')
                <a href="{{ route('measurements.templates.index') }}" class="rounded-lg border border-slate-700 bg-slate-950 px-4 py-2 text-sm font-medium text-slate-200 hover:border-emerald-500/50">
                    Measurement Templates
                </a>
            @endcan
            @can('shop.manage')
                <a href="{{ route('tenant.shop.edit') }}" class="rounded-lg border border-slate-700 bg-slate-950 px-4 py-2 text-sm font-medium text-slate-200 hover:border-emerald-500/50">
                    Configure Shop &amp; GST
                </a>
            @endcan
            @can('branches.manage')
                <a href="{{ route('tenant.branches.index') }}" class="rounded-lg border border-slate-700 bg-slate-950 px-4 py-2 text-sm font-medium text-slate-200 hover:border-emerald-500/50">
                    Manage Branches
                </a>
            @endcan
            @can('staff.manage')
                <a href="{{ route('tenant.staff.index') }}" class="rounded-lg border border-slate-700 bg-slate-950 px-4 py-2 text-sm font-medium text-slate-200 hover:border-emerald-500/50">
                    Add Staff / Karigar
                </a>
            @endcan
        </div>
    </div>
@endsection
