@extends('layouts.app')

@section('title', 'Karigar Wage Ledger')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="{{ route('workshop.index') }}" class="text-sm text-slate-400 hover:text-white">&larr; Back to Workshop</a>
            <h1 class="mt-1 text-2xl font-bold text-white">Karigar Wage Ledger &amp; Payouts</h1>
        </div>
        @can('reports.view')
            <a href="{{ route('reports.export.karigars') }}" class="rounded-lg border border-slate-700 px-4 py-2 text-sm font-medium text-slate-200 hover:bg-slate-800">
                Export Ledger (Excel)
            </a>
        @endcan
    </div>

    <div class="mt-8 grid gap-8 lg:grid-cols-3">
        <div class="overflow-hidden rounded-2xl border border-slate-800 bg-slate-900/70 lg:col-span-2">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-800 bg-slate-950/60 text-xs uppercase tracking-wider text-slate-400">
                    <tr>
                        <th class="px-4 py-3">Worker</th>
                        <th class="px-4 py-3">Pending</th>
                        <th class="px-4 py-3">Completed Pcs</th>
                        <th class="px-4 py-3">Earned</th>
                        <th class="px-4 py-3">Paid</th>
                        <th class="px-4 py-3 text-right">Net Payable</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800">
                    @foreach ($ledger as $row)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-medium text-white">{{ $row['name'] }}</div>
                                <div class="text-xs text-slate-400">{{ str_replace('_', ' ', ucfirst($row['role_name'])) }}</div>
                            </td>
                            <td class="px-4 py-3 text-slate-300">{{ $row['pending_tasks'] }}</td>
                            <td class="px-4 py-3 text-slate-300">{{ $row['completed_pieces'] }}</td>
                            <td class="px-4 py-3 font-mono text-slate-200">{{ number_format($row['earned_wages'], 2) }}</td>
                            <td class="px-4 py-3 font-mono text-emerald-300">{{ number_format($row['paid_amount'], 2) }}</td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-amber-300">{{ number_format($row['net_payable'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="space-y-6">
            <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-6">
                <h2 class="text-base font-semibold text-white">Record Wage Payout</h2>
                <form method="POST" action="{{ route('workshop.payouts.store') }}" class="mt-4 space-y-3.5">
                    @csrf
                    <div>
                        <label for="karigar_id" class="block text-sm font-medium text-slate-300">Worker</label>
                        <select id="karigar_id" name="karigar_id" required class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                            @foreach ($ledger as $row)
                                <option value="{{ $row['user_id'] }}">{{ $row['name'] }} (Due: {{ number_format($row['net_payable'], 2) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="amount" class="block text-sm font-medium text-slate-300">Amount</label>
                            <input id="amount" name="amount" type="number" step="0.01" min="1" required
                                   class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 font-mono text-sm text-white">
                        </div>
                        <div>
                            <label for="payment_mode" class="block text-sm font-medium text-slate-300">Mode</label>
                            <select id="payment_mode" name="payment_mode" class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                                <option value="cash">Cash</option>
                                <option value="upi">UPI</option>
                                <option value="bank">Bank</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="notes" class="block text-sm font-medium text-slate-300">Notes (Optional)</label>
                        <input id="notes" name="notes" type="text" placeholder="Weekly advance / settlement"
                               class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    </div>
                    <button type="submit" class="w-full rounded-lg bg-emerald-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-emerald-400">
                        Record Payout
                    </button>
                </form>
            </div>

            <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-5">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-400">Recent Payouts</h2>
                <div class="mt-3 space-y-2 text-xs">
                    @forelse ($recentPayouts as $payout)
                        <div class="flex justify-between rounded-lg border border-slate-800 bg-slate-950/60 px-3 py-2">
                            <span>{{ $payout->karigar?->name }} ({{ strtoupper($payout->payment_mode) }})</span>
                            <span class="font-mono text-emerald-300">{{ number_format((float) $payout->amount, 2) }}</span>
                        </div>
                    @empty
                        <p class="text-slate-400">No payouts recorded yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
