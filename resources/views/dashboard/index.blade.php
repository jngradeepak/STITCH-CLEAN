@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ $company->name }}</h1>
            <p class="mt-1 text-sm text-slate-500">
                Active Branch: <span class="font-medium text-slate-700">{{ $activeBranch?->name ?? 'Main Branch' }}</span>
                • Invoice Prefix: <span class="font-mono text-slate-700">{{ $company->invoice_prefix }}</span>
            </p>
        </div>

        @if ($company->activeSubscription)
            <div class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-2 text-right">
                <div class="text-xs font-semibold uppercase tracking-wider text-blue-700">
                    {{ $company->activeSubscription->plan?->name ?? 'Plan' }} ({{ ucfirst($company->activeSubscription->status) }})
                </div>
                <div class="text-xs text-slate-600">
                    Valid until {{ $company->activeSubscription->ends_at?->format('d M Y') ?? 'Unlimited' }}
                </div>
            </div>
        @endif
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-5">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Active Orders</div>
            <div class="mt-2 text-3xl font-bold text-slate-900">{{ $activeOrdersCount }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-5">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Pending Balance ({{ $company->currency }})</div>
            <div class="mt-2 text-3xl font-bold text-amber-700">{{ number_format($dueBalanceTotal, 2) }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-5">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Customers</div>
            <div class="mt-2 text-3xl font-bold text-slate-900">{{ $customerCount }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-5">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Staff &amp; Branches</div>
            <div class="mt-2 text-3xl font-bold text-slate-900">{{ $staffCount }} <span class="text-base font-normal text-slate-500">/ {{ $branchCount }}</span></div>
        </div>
    </div>

    <div class="mt-8 rounded-2xl border border-slate-200 bg-white shadow-xs p-6">
        <h2 class="text-base font-semibold text-slate-900">Quick Actions</h2>
        <div class="mt-4 flex flex-wrap gap-3">
            @can('orders.create')
                <a href="{{ route('pos.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-slate-900 shadow-xs hover:bg-blue-700">
                    + Book Order (POS)
                </a>
            @endcan
            @can('orders.view')
                <a href="{{ route('orders.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:border-blue-500">
                    View Orders
                </a>
            @endcan
            @can('customers.manage')
                <a href="{{ route('customers.create') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:border-blue-500">
                    + New Customer
                </a>
            @endcan
            @can('catalog.manage')
                <a href="{{ route('catalog.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:border-blue-500">
                    Service Catalog
                </a>
            @endcan
            @can('customers.view')
                <a href="{{ route('customers.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:border-blue-500">
                    Customer Directory
                </a>
            @endcan
            @can('measurements.manage')
                <a href="{{ route('measurements.templates.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:border-blue-500">
                    Measurement Templates
                </a>
            @endcan
            @can('shop.manage')
                <a href="{{ route('tenant.shop.edit') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:border-blue-500">
                    Configure Shop &amp; GST
                </a>
            @endcan
            @can('branches.manage')
                <a href="{{ route('tenant.branches.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:border-blue-500">
                    Manage Branches
                </a>
            @endcan
            @can('staff.manage')
                <a href="{{ route('tenant.staff.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:border-blue-500">
                    Add Staff / Karigar
                </a>
            @endcan
        </div>
    </div>
@endsection
