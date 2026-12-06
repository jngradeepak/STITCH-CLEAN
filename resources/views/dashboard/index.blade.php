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
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Today's Collection ({{ $company->currency }})</div>
            <div class="mt-2 text-3xl font-bold text-emerald-700">{{ number_format((float) $todayCollection['total_collected'], 2) }}</div>
            <div class="mt-1 text-xs text-slate-500">
                Cash: <span class="font-mono">{{ number_format((float) $todayCollection['by_mode']['cash'], 2) }}</span> •
                UPI: <span class="font-mono">{{ number_format((float) $todayCollection['by_mode']['upi'], 2) }}</span>
            </div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-5">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Pending Balance ({{ $company->currency }})</div>
            <div class="mt-2 text-3xl font-bold text-amber-700">{{ number_format($dueBalanceTotal, 2) }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-5">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">Due Today / Overdue</div>
            <div class="mt-2 text-3xl font-bold text-slate-900">
                {{ $dueTodayCount }}
                <span class="text-base font-semibold {{ $overdueCount > 0 ? 'text-rose-600' : 'text-slate-400' }}">/ {{ $overdueCount }} overdue</span>
            </div>
            <div class="mt-1 text-xs text-slate-500">{{ $customerCount }} customers • {{ $staffCount }} staff • {{ $branchCount }} branch(es)</div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-600">Due Today ({{ $dueTodayCount }})</h2>
                @can('orders.view')
                    <a href="{{ route('reports.index') }}" class="text-xs font-medium text-blue-600 hover:underline">Full Schedule</a>
                @endcan
            </div>
            <div class="mt-3 space-y-2">
                @forelse ($dueTodayOrders as $order)
                    <div class="flex items-center justify-between rounded-lg border border-slate-100 bg-slate-50 px-3 py-2 text-xs">
                        <div>
                            <a href="{{ route('orders.show', $order) }}" class="font-mono font-bold text-blue-600 hover:underline">{{ $order->order_number }}</a>
                            <span class="ml-2 font-medium text-slate-900">{{ $order->customer?->name }}</span>
                        </div>
                        <span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $order->statusEnum()->badgeClasses() }}">
                            {{ $order->statusEnum()->label() }}
                        </span>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">No deliveries scheduled for today.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-rose-700">Overdue Orders ({{ $overdueCount }})</h2>
                @can('orders.view')
                    <a href="{{ route('orders.index') }}" class="text-xs font-medium text-blue-600 hover:underline">View All</a>
                @endcan
            </div>
            <div class="mt-3 space-y-2">
                @forelse ($overdueOrders as $order)
                    <div class="flex items-center justify-between rounded-lg border border-rose-100 bg-rose-50/50 px-3 py-2 text-xs">
                        <div>
                            <a href="{{ route('orders.show', $order) }}" class="font-mono font-bold text-blue-600 hover:underline">{{ $order->order_number }}</a>
                            <span class="ml-2 font-medium text-slate-900">{{ $order->customer?->name }}</span>
                        </div>
                        <span class="font-mono text-rose-700">Due {{ $order->delivery_date?->format('d M') }}</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">No overdue orders. Great job!</p>
                @endforelse
            </div>
        </div>
    </div>

    @php
        $showMyWageCard = ! empty($myWageStatement) && (
            $myWageStatement['member']->role_name !== \App\Modules\AuthTenant\Enums\UserRole::SHOP_OWNER->value
            || $myWageStatement['monthly_salary'] > 0
            || $myWageStatement['earned_wages'] > 0
            || $myWageStatement['paid_amount'] > 0
        );
    @endphp
    @if ($showMyWageCard)
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-600">My Salary &amp; Wages</h2>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Mode: <span class="font-medium text-slate-700">{{ $myWageStatement['wage_label'] }}</span>
                        @if ($myWageStatement['wage_type'] === 'monthly' && $myWageStatement['monthly_salary'] > 0)
                            ({{ $company->currency }} {{ number_format($myWageStatement['monthly_salary'], 2) }}/mo)
                        @endif
                    </p>
                </div>
                <a href="{{ route('workshop.my-wages') }}" class="text-xs font-semibold text-blue-600 hover:underline">
                    View Full Statement &rarr;
                </a>
            </div>
            <div class="mt-4 grid gap-3 sm:grid-cols-3">
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-3">
                    <div class="text-xs text-slate-500">Total Earned</div>
                    <div class="mt-1 font-mono text-lg font-bold text-slate-900">{{ $company->currency }} {{ number_format($myWageStatement['earned_wages'], 2) }}</div>
                </div>
                <div class="rounded-xl border border-slate-100 bg-blue-50/60 p-3">
                    <div class="text-xs text-slate-500">Total Paid</div>
                    <div class="mt-1 font-mono text-lg font-bold text-blue-700">{{ $company->currency }} {{ number_format($myWageStatement['paid_amount'], 2) }}</div>
                </div>
                <div class="rounded-xl border border-amber-200 bg-amber-50/60 p-3">
                    <div class="text-xs text-amber-800">Net Payable</div>
                    <div class="mt-1 font-mono text-lg font-bold text-amber-700">{{ $company->currency }} {{ number_format($myWageStatement['net_payable'], 2) }}</div>
                </div>
            </div>
        </div>
    @endif

    <div class="mt-8 rounded-2xl border border-slate-200 bg-white shadow-xs p-6">
        <h2 class="text-base font-semibold text-slate-900">Quick Actions</h2>
        <div class="mt-4 flex flex-wrap gap-3">
            @can('orders.create')
                <a href="{{ route('pos.create') }}" class="rounded-lg bg-blue-950 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-900">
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
