@extends('layouts.app')

@section('title', __('SaaS Payments') . ' — ' . __('Super Admin'))

@section('content')
    <div>
        <h1 class="text-2xl font-bold text-slate-900">{{ __('SaaS Payments Ledger') }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ __('All Razorpay, Stripe, and manually assigned subscription payments across tenants.') }}</p>
    </div>

    <div class="mt-6 overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-xs">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 bg-blue-50/50 text-xs uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-4 py-3">{{ __('Date') }}</th>
                    <th class="px-4 py-3">{{ __('Shop') }}</th>
                    <th class="px-4 py-3">{{ __('Plan') }}</th>
                    <th class="px-4 py-3">{{ __('Gateway') }}</th>
                    <th class="px-4 py-3">{{ __('Transaction ID') }}</th>
                    <th class="px-4 py-3">{{ __('Status') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('Amount') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($payments as $payment)
                    <tr>
                        <td class="px-4 py-3 text-xs text-slate-500">{{ $payment->created_at?->format('d M Y, H:i') }}</td>
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $payment->company?->name ?? 'Shop' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $payment->subscription?->plan?->name ?? 'Plan' }}</td>
                        <td class="px-4 py-3 uppercase text-xs font-semibold text-slate-600">{{ $payment->gateway }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $payment->transaction_id }}</td>
                        <td class="px-4 py-3 text-emerald-700 font-medium">{{ ucfirst($payment->status) }}</td>
                        <td class="px-4 py-3 text-right font-mono font-semibold text-slate-900">
                            {{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-slate-500">No SaaS payments recorded yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.pagination', ['paginator' => $payments, 'label' => 'payments', 'perPage' => $perPage, 'perPageOptions' => [10, 20, 25, 50, 100]])
@endsection
