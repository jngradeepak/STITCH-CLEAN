@extends('layouts.app')

@section('title', __('My Salary & Wages'))

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="{{ route('dashboard') }}" class="text-sm text-slate-500 hover:text-slate-900">&larr; {{ __('Back to Dashboard') }}</a>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ __('My Salary & Wages') }}</h1>
            <p class="mt-1 text-sm text-slate-500">
                {{ __('Mode:') }} <span class="font-semibold text-slate-700">{{ __($statement['wage_label']) }}</span>
                @if ($statement['wage_type'] === 'monthly' && $statement['monthly_salary'] > 0)
                    • {{ __('Base Monthly Salary:') }} <span class="font-mono font-semibold text-slate-700">{{ $currency }} {{ number_format($statement['monthly_salary'], 2) }}</span>
                @endif
            </p>
        </div>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">{{ __('Total Earned') }} ({{ $currency }})</div>
            <div class="mt-2 font-mono text-2xl font-bold text-slate-900">{{ number_format($statement['earned_wages'], 2) }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">{{ __('Total Paid') }} ({{ $currency }})</div>
            <div class="mt-2 font-mono text-2xl font-bold text-blue-700">{{ number_format($statement['paid_amount'], 2) }}</div>
        </div>
        <div class="rounded-2xl border border-amber-200 bg-amber-50/50 p-5 shadow-xs">
            <div class="text-xs font-medium uppercase tracking-wider text-amber-800">{{ __('Net Payable') }} ({{ $currency }})</div>
            <div class="mt-2 font-mono text-2xl font-bold text-amber-700">{{ number_format($statement['net_payable'], 2) }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">{{ __('Workshop Pieces') }}</div>
            <div class="mt-2 text-2xl font-bold text-slate-900">{{ $statement['completed_pieces'] }} <span class="text-sm font-normal text-slate-500">{{ __('done') }} / {{ $statement['pending_tasks'] }} {{ __('pending') }}</span></div>
        </div>
    </div>

    <div class="mt-8 grid gap-8 lg:grid-cols-2">
        @if ($statement['wage_type'] === 'monthly' || $statement['salary_credits']->isNotEmpty())
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
                <div class="border-b border-slate-200 bg-blue-50/50 px-5 py-3">
                    <h2 class="text-base font-semibold text-slate-900">{{ __('Monthly Salary Breakdown') }}</h2>
                </div>
                <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5">{{ __('Month') }}</th>
                            <th class="px-4 py-2.5">{{ __('Base') }}</th>
                            <th class="px-4 py-2.5">{{ __('Absent') }}</th>
                            <th class="px-4 py-2.5">{{ __('Deduction') }}</th>
                            <th class="px-4 py-2.5 text-right">{{ __('Credited') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($statement['salary_credits'] as $credit)
                            <tr>
                                <td class="px-4 py-2.5 font-mono font-medium text-slate-900">{{ $credit->salary_month }}</td>
                                <td class="px-4 py-2.5 font-mono text-slate-600">{{ number_format((float) $credit->base_salary, 2) }}</td>
                                <td class="px-4 py-2.5 text-slate-600">{{ rtrim(rtrim(number_format((float) $credit->absent_days, 2), '0'), '.') }} / {{ $credit->working_days }}d</td>
                                <td class="px-4 py-2.5 font-mono text-rose-600">{{ number_format((float) $credit->deduction_amount, 2) }}</td>
                                <td class="px-4 py-2.5 text-right font-mono font-bold text-slate-900">{{ number_format((float) $credit->amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-slate-500">No monthly salary credits recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
            </div>
        @endif

        @if ($statement['wage_type'] === 'piece_rate' || $statement['assignments']->isNotEmpty())
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
                <div class="border-b border-slate-200 bg-blue-50/50 px-5 py-3">
                    <h2 class="text-base font-semibold text-slate-900">{{ __('Per-Piece Workshop Jobs') }}</h2>
                </div>
                <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5">{{ __('Garment / Tag') }}</th>
                            <th class="px-4 py-2.5">{{ __('Stage') }}</th>
                            <th class="px-4 py-2.5">{{ __('Status') }}</th>
                            <th class="px-4 py-2.5 text-right">{{ __('Wage') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($statement['assignments'] as $assignment)
                            <tr>
                                <td class="px-4 py-2.5">
                                    <div class="font-medium text-slate-900">{{ $assignment->orderItem?->garment_name ?? 'Garment' }}</div>
                                    <div class="font-mono text-xs text-slate-500">{{ $assignment->orderItem?->item_tag_code }}</div>
                                </td>
                                <td class="px-4 py-2.5 text-slate-600">{{ str_replace('_', ' ', ucfirst($assignment->stage)) }}</td>
                                <td class="px-4 py-2.5">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $assignment->status === 'completed' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                        {{ ucfirst($assignment->status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right font-mono font-semibold text-slate-900">{{ number_format((float) $assignment->wage_amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-slate-500">No piece-rate jobs assigned yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                </div>
            </div>
        @endif

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 bg-blue-50/50 px-5 py-3">
                <h2 class="text-base font-semibold text-slate-900">Payouts &amp; Advances Received</h2>
            </div>
            <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-2.5">Date</th>
                        <th class="px-4 py-2.5">Mode</th>
                        <th class="px-4 py-2.5">Notes</th>
                        <th class="px-4 py-2.5 text-right">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($statement['payouts'] as $payout)
                        <tr>
                            <td class="px-4 py-2.5 text-slate-600">{{ $payout->paid_at?->format('d M Y') }}</td>
                            <td class="px-4 py-2.5 uppercase text-xs font-semibold text-slate-700">{{ $payout->payment_mode }}</td>
                            <td class="px-4 py-2.5 text-slate-600">{{ $payout->notes ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-right font-mono font-bold text-blue-700">{{ number_format((float) $payout->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-6 text-center text-slate-500">No payouts recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>
    </div>
@endsection
