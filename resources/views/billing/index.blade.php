@extends('layouts.app')

@section('title', 'Billing & Subscription')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Billing &amp; Subscription</h1>
            <p class="mt-1 text-sm text-slate-500">
                Deployment Mode:
                <span class="font-mono font-semibold text-blue-700">
                    {{ $isSelfHosted ? 'Self-Hosted Standalone License' : 'Multi-Tenant SaaS' }}
                </span>
            </p>
        </div>

        @if ($company->activeSubscription)
            <div class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-2.5 text-right">
                <div class="text-sm font-semibold text-blue-700">
                    {{ $company->activeSubscription->plan?->name }} ({{ ucfirst($company->activeSubscription->status) }})
                </div>
                <div class="text-xs text-slate-600">
                    Monthly Orders: <span class="font-mono">{{ $monthlyOrderCount }}</span>
                    @if ($company->activeSubscription->plan?->max_monthly_orders)
                        / {{ $company->activeSubscription->plan->max_monthly_orders }}
                    @else
                        / Unlimited
                    @endif
                    • Expires {{ $company->activeSubscription->ends_at?->format('d M Y') ?? 'Never' }}
                </div>
            </div>
        @endif
    </div>

    <div class="mt-8 grid gap-6 md:grid-cols-3">
        @foreach ($plans as $plan)
            <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white shadow-xs p-6">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">{{ $plan->name }}</h2>
                    <div class="mt-2 font-mono text-2xl font-bold text-blue-600">
                        &#8377;{{ number_format((float) $plan->price_inr, 0) }}
                        <span class="text-xs font-normal text-slate-500">/ {{ $plan->billing_cycle }} (or ${{ number_format((float) $plan->price_usd, 0) }})</span>
                    </div>
                    <ul class="mt-4 space-y-2 text-xs text-slate-600">
                        <li>Branches: Up to {{ $plan->max_branches }}</li>
                        <li>Orders: {{ $plan->max_monthly_orders ? $plan->max_monthly_orders . ' / month' : 'Unlimited' }}</li>
                        <li>WhatsApp API: {{ $plan->whatsapp_api_enabled ? 'Included' : 'Click-to-WhatsApp' }}</li>
                    </ul>
                </div>

                @if (! $isSelfHosted)
                    <form method="POST" action="{{ route('billing.subscribe') }}" class="mt-6 space-y-2">
                        @csrf
                        <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                        <select name="gateway" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900">
                            <option value="razorpay">Razorpay (UPI / Card)</option>
                            <option value="stripe">Stripe (Global Card)</option>
                        </select>
                        <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-slate-900 shadow-xs hover:bg-blue-700">
                            Activate {{ $plan->name }}
                        </button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>

    @if ($payments->isNotEmpty())
        <div class="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 bg-blue-50/50 px-5 py-3">
                <h2 class="text-base font-semibold text-slate-900">Subscription Payment History</h2>
            </div>
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-2.5">Plan</th>
                        <th class="px-4 py-2.5">Gateway</th>
                        <th class="px-4 py-2.5">Transaction ID</th>
                        <th class="px-4 py-2.5">Status</th>
                        <th class="px-4 py-2.5 text-right">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($payments as $p)
                        <tr>
                            <td class="px-4 py-2.5 text-slate-900">{{ $p->subscription?->plan?->name ?? 'Plan' }}</td>
                            <td class="px-4 py-2.5 uppercase text-slate-600">{{ $p->gateway }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs text-slate-600">{{ $p->transaction_id }}</td>
                            <td class="px-4 py-2.5 text-blue-700">{{ ucfirst($p->status) }}</td>
                            <td class="px-4 py-2.5 text-right font-mono text-slate-900">{{ $p->currency }} {{ number_format((float) $p->amount, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
