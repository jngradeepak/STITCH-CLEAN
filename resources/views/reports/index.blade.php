@extends('layouts.app')

@section('title', __('Reports & Analytics'))

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ __('Reports & Analytics') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('Daily collections, delivery schedule, service revenue, and worker ledger.') }}</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('reports.export.sales', array_filter(['from' => $fromDate, 'to' => $toDate, 'branch_id' => $branchId > 0 ? $branchId : null])) }}"
               class="rounded-lg border border-slate-300 px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">
                {{ __('Export Sales (.xlsx)') }}
            </a>
            <a href="{{ route('reports.export.karigars') }}"
               class="rounded-lg border border-slate-300 px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">
                {{ __('Export Worker Ledger (.xlsx)') }}
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('reports.index') }}" class="mt-6 flex flex-wrap items-end gap-3">
        <input type="hidden" name="per_page" value="{{ $perPage }}">
        <div>
            <label for="from" class="block text-xs text-slate-500">{{ __('From Date') }}</label>
            <input id="from" name="from" type="date" value="{{ $fromDate }}" class="mt-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900">
        </div>
        <div>
            <label for="to" class="block text-xs text-slate-500">{{ __('To Date') }}</label>
            <input id="to" name="to" type="date" value="{{ $toDate }}" class="mt-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900">
        </div>
        @if (isset($branches) && $branches->count() > 1)
            <div>
                <label for="branch_id" class="block text-xs text-slate-500">{{ __('Branch') }}</label>
                <select id="branch_id" name="branch_id" class="mt-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900">
                    <option value="">{{ __('All Branches') }}</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected(($branchId ?? 0) === $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <button type="submit" class="rounded-lg bg-blue-950 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-900">
            {{ __('Apply Range') }}
        </button>
    </form>

    {{-- Daily Collection Breakdown --}}
    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-4">
            <div class="text-xs uppercase text-slate-500">{{ __('Total Collected') }}</div>
            <div class="mt-1 font-mono text-2xl font-bold text-blue-600">{{ $company->currency }} {{ number_format($collection['total_collected'], 2) }}</div>
        </div>
        @foreach ($collection['by_mode'] as $mode => $amount)
            <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-4">
                <div class="text-xs uppercase text-slate-500">{{ strtoupper($mode) }}</div>
                <div class="mt-1 font-mono text-xl font-bold text-slate-900">{{ number_format($amount, 2) }}</div>
            </div>
        @endforeach
    </div>

    {{-- Service-Wise Revenue & Delivery Schedule --}}
    <div class="mt-8 grid gap-8 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-5">
            <h2 class="text-base font-semibold text-slate-900">{{ __('Service-Wise Revenue') }}</h2>
            <div class="mt-4 space-y-3 text-sm">
                @foreach ($serviceRevenue as $type => $stats)
                    <div class="flex items-center justify-between rounded-xl border border-slate-200 bg-blue-50/50 px-4 py-3">
                        <div>
                            <div class="font-medium text-slate-900">{{ __(str_replace('_', ' ', ucfirst($type))) }}</div>
                            <div class="text-xs text-slate-500">{{ $stats['items'] }} {{ __('piece(s)') }}</div>
                        </div>
                        <div class="font-mono font-bold text-blue-700">{{ $company->currency }} {{ number_format($stats['revenue'], 2) }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-5">
            <h2 class="text-base font-semibold text-slate-900">{{ __('Delivery Schedule') }}</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-3 text-center">
                <div class="rounded-xl border border-rose-200 bg-rose-50 p-3">
                    <div class="text-xs text-rose-700">{{ __('Overdue') }}</div>
                    <div class="mt-1 text-2xl font-bold text-slate-900">{{ $schedule['overdue']->count() }}</div>
                </div>
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-3">
                    <div class="text-xs text-amber-700">{{ __('Due Today') }}</div>
                    <div class="mt-1 text-2xl font-bold text-slate-900">{{ $schedule['due_today']->count() }}</div>
                </div>
                <div class="rounded-xl border border-blue-200 bg-blue-50 p-3">
                    <div class="text-xs text-blue-700">{{ __('Due Tomorrow') }}</div>
                    <div class="mt-1 text-2xl font-bold text-slate-900">{{ $schedule['due_tomorrow']->count() }}</div>
                </div>
            </div>

            @if ($schedule['overdue']->isNotEmpty() || $schedule['due_today']->isNotEmpty())
                <div class="mt-4 space-y-2 text-xs">
                    @foreach ($schedule['overdue']->take(4) as $o)
                        <a href="{{ route('orders.show', $o) }}" class="flex justify-between rounded-lg border border-rose-200 bg-rose-50/50 px-3 py-2 hover:border-rose-300">
                            <span class="font-mono text-rose-700">{{ $o->order_number }} — {{ $o->customer?->name }}</span>
                            <span class="text-slate-500">Was due {{ $o->delivery_date?->format('d M') }}</span>
                        </a>
                    @endforeach
                    @foreach ($schedule['due_today']->take(4) as $o)
                        <a href="{{ route('orders.show', $o) }}" class="flex justify-between rounded-lg border border-amber-200 bg-amber-50/50 px-3 py-2 hover:border-amber-300">
                            <span class="font-mono text-amber-700">{{ $o->order_number }} — {{ $o->customer?->name }}</span>
                            <span class="text-slate-500">Due Today</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Karigar Performance Summary --}}
    <div class="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="border-b border-slate-200 bg-blue-50/50 px-5 py-3">
            <h2 class="text-base font-semibold text-slate-900">Worker Performance &amp; Payable Summary</h2>
        </div>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-4 py-2.5">Worker</th>
                    <th class="px-4 py-2.5">Wage Mode</th>
                    <th class="px-4 py-2.5">Pending</th>
                    <th class="px-4 py-2.5">Completed Pcs</th>
                    <th class="px-4 py-2.5">Earned</th>
                    <th class="px-4 py-2.5">Paid</th>
                    <th class="px-4 py-2.5 text-right">Net Payable</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @foreach ($karigarLedger as $row)
                    <tr>
                        <td class="px-4 py-2.5 font-medium text-slate-900">{{ $row['name'] }}</td>
                        <td class="px-4 py-2.5 text-xs text-slate-600">
                            {{ $row['wage_label'] }}
                            @if ($row['wage_type'] === 'monthly' && $row['monthly_salary'] > 0)
                                ({{ number_format($row['monthly_salary'], 2) }}/mo)
                            @endif
                        </td>
                        <td class="px-4 py-2.5 text-slate-600">{{ $row['pending_tasks'] }}</td>
                        <td class="px-4 py-2.5 text-slate-600">{{ $row['completed_pieces'] }}</td>
                        <td class="px-4 py-2.5 font-mono text-slate-700">{{ number_format($row['earned_wages'], 2) }}</td>
                        <td class="px-4 py-2.5 font-mono text-blue-700">{{ number_format($row['paid_amount'], 2) }}</td>
                        <td class="px-4 py-2.5 text-right font-mono font-bold text-amber-700">{{ number_format($row['net_payable'], 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $karigarLedger, 'label' => 'workers', 'perPage' => $perPage])
@endsection
