@extends('layouts.app')

@section('title', 'Reports & Analytics')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">Reports &amp; Analytics</h1>
            <p class="mt-1 text-sm text-slate-400">Daily collections, delivery schedule, service revenue, and karigar ledger.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('reports.export.sales', ['from' => $fromDate, 'to' => $toDate]) }}"
               class="rounded-lg border border-slate-700 px-3.5 py-2 text-xs font-medium text-slate-200 hover:bg-slate-800">
                Export Sales (.xlsx)
            </a>
            <a href="{{ route('reports.export.karigars') }}"
               class="rounded-lg border border-slate-700 px-3.5 py-2 text-xs font-medium text-slate-200 hover:bg-slate-800">
                Export Karigar Ledger (.xlsx)
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('reports.index') }}" class="mt-6 flex flex-wrap items-end gap-3">
        <div>
            <label for="from" class="block text-xs text-slate-400">From Date</label>
            <input id="from" name="from" type="date" value="{{ $fromDate }}" class="mt-1 rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 text-sm text-white">
        </div>
        <div>
            <label for="to" class="block text-xs text-slate-400">To Date</label>
            <input id="to" name="to" type="date" value="{{ $toDate }}" class="mt-1 rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 text-sm text-white">
        </div>
        <button type="submit" class="rounded-lg bg-emerald-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-emerald-400">
            Apply Range
        </button>
    </form>

    {{-- Daily Collection Breakdown --}}
    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-4">
            <div class="text-xs uppercase text-slate-400">Total Collected</div>
            <div class="mt-1 font-mono text-2xl font-bold text-emerald-400">{{ $company->currency }} {{ number_format($collection['total_collected'], 2) }}</div>
        </div>
        @foreach ($collection['by_mode'] as $mode => $amount)
            <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-4">
                <div class="text-xs uppercase text-slate-400">{{ strtoupper($mode) }}</div>
                <div class="mt-1 font-mono text-xl font-bold text-white">{{ number_format($amount, 2) }}</div>
            </div>
        @endforeach
    </div>

    {{-- Service-Wise Revenue & Delivery Schedule --}}
    <div class="mt-8 grid gap-8 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-5">
            <h2 class="text-base font-semibold text-white">Service-Wise Revenue</h2>
            <div class="mt-4 space-y-3 text-sm">
                @foreach ($serviceRevenue as $type => $stats)
                    <div class="flex items-center justify-between rounded-xl border border-slate-800 bg-slate-950/60 px-4 py-3">
                        <div>
                            <div class="font-medium text-white">{{ str_replace('_', ' ', ucfirst($type)) }}</div>
                            <div class="text-xs text-slate-400">{{ $stats['items'] }} piece(s)</div>
                        </div>
                        <div class="font-mono font-bold text-emerald-300">{{ $company->currency }} {{ number_format($stats['revenue'], 2) }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-5">
            <h2 class="text-base font-semibold text-white">Delivery Schedule</h2>
            <div class="mt-4 grid gap-3 sm:grid-cols-3 text-center">
                <div class="rounded-xl border border-rose-500/30 bg-rose-500/10 p-3">
                    <div class="text-xs text-rose-300">Overdue</div>
                    <div class="mt-1 text-2xl font-bold text-white">{{ $schedule['overdue']->count() }}</div>
                </div>
                <div class="rounded-xl border border-amber-500/30 bg-amber-500/10 p-3">
                    <div class="text-xs text-amber-300">Due Today</div>
                    <div class="mt-1 text-2xl font-bold text-white">{{ $schedule['due_today']->count() }}</div>
                </div>
                <div class="rounded-xl border border-sky-500/30 bg-sky-500/10 p-3">
                    <div class="text-xs text-sky-300">Due Tomorrow</div>
                    <div class="mt-1 text-2xl font-bold text-white">{{ $schedule['due_tomorrow']->count() }}</div>
                </div>
            </div>

            @if ($schedule['overdue']->isNotEmpty() || $schedule['due_today']->isNotEmpty())
                <div class="mt-4 space-y-2 text-xs">
                    @foreach ($schedule['overdue']->take(4) as $o)
                        <a href="{{ route('orders.show', $o) }}" class="flex justify-between rounded-lg border border-rose-500/20 bg-slate-950 px-3 py-2 hover:border-rose-500/50">
                            <span class="font-mono text-rose-300">{{ $o->order_number }} — {{ $o->customer?->name }}</span>
                            <span class="text-slate-400">Was due {{ $o->delivery_date?->format('d M') }}</span>
                        </a>
                    @endforeach
                    @foreach ($schedule['due_today']->take(4) as $o)
                        <a href="{{ route('orders.show', $o) }}" class="flex justify-between rounded-lg border border-amber-500/20 bg-slate-950 px-3 py-2 hover:border-amber-500/50">
                            <span class="font-mono text-amber-300">{{ $o->order_number }} — {{ $o->customer?->name }}</span>
                            <span class="text-slate-400">Due Today</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Karigar Performance Summary --}}
    <div class="mt-8 overflow-hidden rounded-2xl border border-slate-800 bg-slate-900/70">
        <div class="border-b border-slate-800 bg-slate-950/60 px-5 py-3">
            <h2 class="text-base font-semibold text-white">Karigar Performance &amp; Payable Summary</h2>
        </div>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-800 text-xs uppercase tracking-wider text-slate-400">
                <tr>
                    <th class="px-4 py-2.5">Worker</th>
                    <th class="px-4 py-2.5">Pending</th>
                    <th class="px-4 py-2.5">Completed Pcs</th>
                    <th class="px-4 py-2.5">Earned</th>
                    <th class="px-4 py-2.5">Paid</th>
                    <th class="px-4 py-2.5 text-right">Net Payable</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                @foreach ($karigarLedger as $row)
                    <tr>
                        <td class="px-4 py-2.5 font-medium text-white">{{ $row['name'] }}</td>
                        <td class="px-4 py-2.5 text-slate-300">{{ $row['pending_tasks'] }}</td>
                        <td class="px-4 py-2.5 text-slate-300">{{ $row['completed_pieces'] }}</td>
                        <td class="px-4 py-2.5 font-mono text-slate-200">{{ number_format($row['earned_wages'], 2) }}</td>
                        <td class="px-4 py-2.5 font-mono text-emerald-300">{{ number_format($row['paid_amount'], 2) }}</td>
                        <td class="px-4 py-2.5 text-right font-mono font-bold text-amber-300">{{ number_format($row['net_payable'], 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
