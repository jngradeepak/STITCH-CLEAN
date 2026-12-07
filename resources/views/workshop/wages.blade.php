@extends('layouts.app')

@section('title', __('Karigar Wage Ledger'))

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="{{ route('workshop.index') }}" class="text-sm text-slate-500 hover:text-slate-900">&larr; {{ __('Back to Workshop') }}</a>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ __('Karigar Wage Ledger & Payouts') }}</h1>
        </div>
        @can('reports.view')
            <a href="{{ route('reports.export.karigars') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                {{ __('Export Ledger (Excel)') }}
            </a>
        @endcan
    </div>

    <div class="mt-8 grid gap-8 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-blue-50/50 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">{{ __('Worker') }}</th>
                            <th class="px-4 py-3">{{ __('Wage Mode') }}</th>
                            <th class="px-4 py-3">{{ __('Pending') }}</th>
                            <th class="px-4 py-3">{{ __('Completed Pcs') }}</th>
                            <th class="px-4 py-3">{{ __('Earned') }}</th>
                            <th class="px-4 py-3">{{ __('Paid') }}</th>
                            <th class="px-4 py-3">{{ __('Date') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Net Payable') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($ledger as $row)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900">{{ $row['name'] }}</div>
                                    <div class="text-xs text-slate-500">{{ str_replace('_', ' ', ucfirst($row['role_name'])) }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-xs font-medium text-slate-800">{{ $row['wage_label'] }}</div>
                                    @if ($row['wage_type'] === 'monthly' && $row['monthly_salary'] > 0)
                                        <div class="font-mono text-xs text-slate-500">{{ number_format($row['monthly_salary'], 2) }}/mo</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ $row['pending_tasks'] }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $row['completed_pieces'] }}</td>
                                <td class="px-4 py-3 font-mono text-slate-700">{{ number_format($row['earned_wages'], 2) }}</td>
                                <td class="px-4 py-3 font-mono text-blue-700">{{ number_format($row['paid_amount'], 2) }}</td>
                                <td class="px-4 py-3 text-xs text-slate-600 whitespace-nowrap">
                                    @if ($row['last_paid_at'])
                                        <div class="font-medium text-slate-800">Paid: {{ $row['last_paid_at'] }}</div>
                                    @endif
                                    @if ($row['last_credit_month'])
                                        <div class="text-slate-500">Month: {{ $row['last_credit_month'] }}</div>
                                    @elseif ($row['last_completed_at'])
                                        <div class="text-slate-500">Work: {{ $row['last_completed_at'] }}</div>
                                    @endif
                                    @if (! $row['last_paid_at'] && ! $row['last_credit_month'] && ! $row['last_completed_at'])
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right font-mono font-bold text-amber-700">{{ number_format($row['net_payable'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $ledger, 'label' => 'workers', 'perPage' => $perPage])
        </div>

        <div class="space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-6">
                <h2 class="text-base font-semibold text-slate-900">Credit / Adjust Monthly Salary</h2>
                <p class="mt-1 text-xs text-slate-500">Credit monthly salary for all or selected Monthly staff, and optionally deduct absent days.</p>
                <form method="POST" action="{{ route('workshop.wages.credit-monthly') }}" class="mt-4 space-y-3.5">
                    @csrf
                    <div>
                        <label for="salary_user_id" class="block text-sm font-medium text-slate-600">Monthly Staff</label>
                        <select id="salary_user_id" name="user_id" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                            <option value="">All Monthly Staff ({{ $monthlyWorkers->count() }})</option>
                            @foreach ($monthlyWorkers as $row)
                                <option value="{{ $row['user_id'] }}">{{ $row['name'] }} ({{ number_format($row['monthly_salary'], 2) }}/mo)</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="salary_month_part" class="block text-sm font-medium text-slate-600">Salary Month</label>
                            @php
                                $currentYear = (int) now()->format('Y');
                                $currentMonthNum = now()->format('m');
                            @endphp
                            <input type="hidden" id="salary_month" name="salary_month" value="{{ now()->format('Y-m') }}">
                            <div class="mt-1 grid grid-cols-2 gap-1.5">
                                <select id="salary_month_part" class="rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm text-slate-900">
                                    @foreach (['01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr', '05' => 'May', '06' => 'Jun', '07' => 'Jul', '08' => 'Aug', '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Dec'] as $num => $label)
                                        <option value="{{ str_pad((string) $num, 2, '0', STR_PAD_LEFT) }}" @selected(str_pad((string) $num, 2, '0', STR_PAD_LEFT) === $currentMonthNum)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <select id="salary_year_part" class="rounded-lg border border-slate-300 bg-white px-2.5 py-2 font-mono text-sm text-slate-900">
                                    @for ($y = $currentYear - 1; $y <= $currentYear + 2; $y++)
                                        <option value="{{ $y }}" @selected($y === $currentYear)>{{ $y }}</option>
                                    @endfor
                                </select>
                            </div>
                        </div>
                        <div id="absent_days_wrap" class="hidden">
                            <label for="absent_days" class="block text-sm font-medium text-slate-600">Absent Days</label>
                            <input id="absent_days" name="absent_days" type="number" step="0.5" min="0" max="31"
                                   placeholder="0"
                                   class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900">
                        </div>
                    </div>
                    <div>
                        <label for="salary_notes" class="block text-sm font-medium text-slate-600">Notes (Optional)</label>
                        <input id="salary_notes" name="notes" type="text" placeholder="e.g. 2 days leave deducted"
                               class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                    </div>
                    <button type="submit"
                            @disabled($monthlyWorkers->isEmpty())
                            class="w-full rounded-lg border border-blue-200 bg-blue-50 px-4 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-100 disabled:cursor-not-allowed disabled:opacity-50">
                        Save Monthly Salary
                    </button>
                </form>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-6">
                <h2 class="text-base font-semibold text-slate-900">Record Wage / Salary Payout</h2>
                <form method="POST" action="{{ route('workshop.payouts.store') }}" class="mt-4 space-y-3.5">
                    @csrf
                    <div>
                        <label for="karigar_id" class="block text-sm font-medium text-slate-600">Worker</label>
                        <select id="karigar_id" name="karigar_id" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                            <option value="">Select Worker...</option>
                            @foreach ($allWorkers->sortByDesc(fn (array $row): float => (float) $row['net_payable']) as $row)
                                <option value="{{ $row['user_id'] }}" data-due="{{ number_format(max(0, (float) $row['net_payable']), 2, '.', '') }}">
                                    {{ $row['name'] }} ({{ $row['wage_label'] }} • {{ $row['net_payable'] > 0 ? 'Due: ' . number_format($row['net_payable'], 2) : 'Settled / Advance' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="amount" class="block text-sm font-medium text-slate-600">Amount</label>
                            <input id="amount" name="amount" type="number" step="0.01" min="1" required
                                   class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900">
                        </div>
                        <div>
                            <label for="payment_mode" class="block text-sm font-medium text-slate-600">Mode</label>
                            <select id="payment_mode" name="payment_mode" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                                <option value="cash">Cash</option>
                                <option value="upi">UPI</option>
                                <option value="bank">Bank</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="paid_at" class="block text-sm font-medium text-slate-600">Payout Date</label>
                        <input id="paid_at" name="paid_at" type="date"
                               value="{{ now()->toDateString() }}"
                               class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900">
                    </div>
                    <div>
                        <label for="notes" class="block text-sm font-medium text-slate-600">Notes (Optional)</label>
                        <input id="notes" name="notes" type="text" placeholder="Weekly advance / settlement"
                               class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                    </div>
                    <button type="submit" class="w-full rounded-lg bg-blue-950 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-900">
                        Record Payout
                    </button>
                </form>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-5">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">Recent Monthly Credits</h2>
                <div class="mt-3 space-y-2 text-xs">
                    @forelse ($recentSalaryCredits as $credit)
                        <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                            <div>
                                <div class="font-medium text-slate-800">{{ $credit->staffUser?->name }} ({{ $credit->salary_month }})</div>
                                @if ((float) $credit->absent_days > 0)
                                    <div class="text-[11px] text-rose-600">
                                        {{ rtrim(rtrim(number_format((float) $credit->absent_days, 2), '0'), '.') }} absent day(s) • -{{ number_format((float) $credit->deduction_amount, 2) }}
                                    </div>
                                @endif
                            </div>
                            <span class="font-mono text-slate-700">{{ number_format((float) $credit->amount, 2) }}</span>
                        </div>
                    @empty
                        <p class="text-slate-500">No monthly salary credits yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-5">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">Recent Payouts</h2>
                <div class="mt-3 space-y-2 text-xs">
                    @forelse ($recentPayouts as $payout)
                        <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-blue-50/50 px-3 py-2">
                            <div>
                                <div class="font-medium text-slate-800">{{ $payout->karigar?->name }} ({{ strtoupper($payout->payment_mode) }})</div>
                                <div class="text-[11px] text-slate-500">{{ $payout->paid_at?->format('d M Y') }}</div>
                            </div>
                            <span class="font-mono text-blue-700">{{ number_format((float) $payout->amount, 2) }}</span>
                        </div>
                    @empty
                        <p class="text-slate-500">No payouts recorded yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const monthSelect = document.getElementById('salary_month_part');
            const yearSelect = document.getElementById('salary_year_part');
            const salaryMonthInput = document.getElementById('salary_month');
            if (monthSelect && yearSelect && salaryMonthInput) {
                const syncSalaryMonth = () => {
                    salaryMonthInput.value = `${yearSelect.value}-${monthSelect.value}`;
                };
                monthSelect.addEventListener('change', syncSalaryMonth);
                yearSelect.addEventListener('change', syncSalaryMonth);
                syncSalaryMonth();
            }

            const staffSelect = document.getElementById('salary_user_id');
            const absentWrap = document.getElementById('absent_days_wrap');
            const absentInput = document.getElementById('absent_days');
            if (!staffSelect || !absentWrap || !absentInput) return;

            function syncAbsentVisibility() {
                const hasSingleStaff = staffSelect.value !== '';
                absentWrap.classList.toggle('hidden', !hasSingleStaff);
                if (!hasSingleStaff) {
                    absentInput.value = '';
                }
            }

            staffSelect.addEventListener('change', syncAbsentVisibility);
            syncAbsentVisibility();

            const payoutWorkerSelect = document.getElementById('karigar_id');
            const payoutAmountInput = document.getElementById('amount');
            if (payoutWorkerSelect && payoutAmountInput) {
                payoutWorkerSelect.addEventListener('change', () => {
                    const selected = payoutWorkerSelect.options[payoutWorkerSelect.selectedIndex];
                    const due = selected ? parseFloat(selected.dataset.due || '0') : 0;
                    payoutAmountInput.value = due > 0 ? due.toFixed(2) : '';
                });
            }
        })();
    </script>
@endsection
