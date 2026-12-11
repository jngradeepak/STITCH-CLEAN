@extends('layouts.app')

@section('title', __('Billing & Subscription'))

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ __('Billing & Subscription') }}</h1>
            <p class="mt-1 text-sm text-slate-500">
                {{ __('Deployment Mode:') }}
                <span class="font-mono font-semibold text-blue-700">
                    {{ $isSelfHosted ? __('Self-Hosted Standalone License') : __('Multi-Tenant SaaS') }}
                </span>
            </p>
        </div>

        @if ($company->activeSubscription)
            <div class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-2.5 text-right">
                <div class="text-sm font-semibold text-blue-700">
                    {{ $company->activeSubscription->plan?->name }} ({{ __(ucfirst($company->activeSubscription->status)) }})
                </div>
                <div class="text-xs text-slate-600">
                    {{ __('Monthly Orders:') }} <span class="font-mono">{{ $monthlyOrderCount }}</span>
                    @if ($company->activeSubscription->plan?->max_monthly_orders)
                        / {{ $company->activeSubscription->plan->max_monthly_orders }}
                    @else
                        / {{ __('Unlimited') }}
                    @endif
                    • {{ __('Expires') }} {{ $company->activeSubscription->ends_at?->format('d M Y') ?? __('Never') }}
                </div>
            </div>
        @endif
    </div>

    @if (! $isSelfHosted && ! $razorpayConfigured && ! $stripeConfigured)
        <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Online payment gateways (Stripe / Razorpay) are not configured yet. Configure API keys in Super Admin Settings (or <code class="font-mono">.env</code>) or contact your platform Super Admin for manual plan assignment.
        </div>
    @endif

    <div class="mt-8 grid gap-6 md:grid-cols-3">
        @foreach ($plans as $plan)
            @php
                $isCurrent = $company->activeSubscription?->plan_id === $plan->id && $company->activeSubscription?->status === 'active';
                $planPrice = $plan->priceForCurrency($saasCurrency);
                $formattedPlanPrice = $settingsService->formatSaasPrice($planPrice, $saasCurrency);
                $razorpayInrAmount = $plan->razorpayInrAmount();
                $showRazorpayButton = $razorpayInrAmount > 0 && ($razorpayConfigured || (! $stripeConfigured && $saasCurrency === 'INR'));
                $showStripeButton = ($stripeConfigured || ! $showRazorpayButton) && $planPrice > 0;
            @endphp
            <div class="flex flex-col justify-between rounded-2xl border {{ $isCurrent ? 'border-blue-500 ring-2 ring-blue-100' : 'border-slate-200' }} bg-white p-6 shadow-xs">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-lg font-bold text-slate-900">{{ $plan->name }}</h2>
                        @if ($isCurrent)
                            <span class="rounded-full bg-blue-50 px-2.5 py-0.5 text-[11px] font-semibold text-blue-700">Current</span>
                        @endif
                    </div>
                    <div class="mt-2 font-mono text-2xl font-bold text-blue-600">
                        {{ $formattedPlanPrice }}
                        <span class="text-xs font-normal text-slate-500">/ {{ $plan->billing_cycle }}</span>
                    </div>
                    <ul class="mt-4 space-y-2 text-xs text-slate-600">
                        <li>Branches: Up to {{ $plan->max_branches }}</li>
                        <li>Orders: {{ $plan->max_monthly_orders ? $plan->max_monthly_orders . ' / month' : 'Unlimited' }}</li>
                        <li>WhatsApp API: {{ $plan->whatsapp_api_enabled ? 'Included' : 'Click-to-WhatsApp' }}</li>
                    </ul>
                </div>

                @if (! $isSelfHosted)
                    <div class="mt-6 space-y-2">
                        @if ($showRazorpayButton)
                            <button type="button"
                                    data-razorpay-plan="{{ $plan->id }}"
                                    @disabled(! $razorpayConfigured)
                                    class="w-full rounded-lg bg-blue-950 px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-blue-900 disabled:cursor-not-allowed disabled:opacity-50">
                                Pay &#8377;{{ number_format($razorpayInrAmount, 0) }} with Razorpay
                            </button>
                        @endif

                        @if ($showStripeButton)
                            <form method="POST" action="{{ route('billing.stripe.checkout') }}">
                                @csrf
                                <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                                <button type="submit"
                                        @disabled(! $stripeConfigured)
                                        class="w-full rounded-lg {{ $showRazorpayButton ? 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' : 'bg-blue-950 text-white shadow-xs hover:bg-blue-900' }} px-4 py-2 text-xs font-semibold transition disabled:cursor-not-allowed disabled:opacity-50">
                                    Pay {{ $formattedPlanPrice }} with Stripe
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    @if ($payments->total() > 0)
        <div class="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 bg-blue-50/50 px-5 py-3">
                <h2 class="text-base font-semibold text-slate-900">{{ __('Subscription Payment History') }}</h2>
            </div>
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-2.5">{{ __('Plan') }}</th>
                        <th class="px-4 py-2.5">{{ __('Gateway') }}</th>
                        <th class="px-4 py-2.5">{{ __('Transaction ID') }}</th>
                        <th class="px-4 py-2.5">{{ __('Status') }}</th>
                        <th class="px-4 py-2.5 text-right">{{ __('Amount') }}</th>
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
        @include('partials.pagination', ['paginator' => $payments, 'label' => 'payments', 'perPage' => $perPage])
    @endif

    @if (! $isSelfHosted && $razorpayConfigured)
        <form id="razorpay-verify-form" method="POST" action="{{ route('billing.razorpay.verify') }}" class="hidden">
            @csrf
            <input type="hidden" name="plan_id" id="rzp_plan_id">
            <input type="hidden" name="razorpay_order_id" id="rzp_order_id">
            <input type="hidden" name="razorpay_payment_id" id="rzp_payment_id">
            <input type="hidden" name="razorpay_signature" id="rzp_signature">
        </form>

        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
        <script>
            (function () {
                const buttons = document.querySelectorAll('[data-razorpay-plan]');
                const csrfToken = '{{ csrf_token() }}';

                buttons.forEach(function (btn) {
                    btn.addEventListener('click', async function () {
                        const planId = btn.getAttribute('data-razorpay-plan');
                        btn.disabled = true;
                        const originalText = btn.textContent;
                        btn.textContent = 'Starting Checkout...';

                        try {
                            const res = await fetch('{{ route('billing.razorpay.checkout') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken
                                },
                                body: JSON.stringify({ plan_id: planId })
                            });

                            const data = await res.json();
                            if (!res.ok) {
                                alert(data.message || 'Unable to start Razorpay checkout.');
                                return;
                            }

                            const options = {
                                key: data.key,
                                amount: data.amount,
                                currency: data.currency,
                                name: 'Stitch & Clean',
                                description: data.plan_name,
                                order_id: data.order_id,
                                prefill: {
                                    name: data.shop_name || '',
                                    email: data.email || '',
                                    contact: data.phone || ''
                                },
                                handler: function (response) {
                                    document.getElementById('rzp_plan_id').value = data.plan_id;
                                    document.getElementById('rzp_order_id').value = response.razorpay_order_id;
                                    document.getElementById('rzp_payment_id').value = response.razorpay_payment_id;
                                    document.getElementById('rzp_signature').value = response.razorpay_signature;
                                    document.getElementById('razorpay-verify-form').submit();
                                }
                            };

                            const rzp = new window.Razorpay(options);
                            rzp.open();
                        } catch (err) {
                            alert('Checkout request failed. Please try again.');
                        } finally {
                            btn.disabled = false;
                            btn.textContent = originalText;
                        }
                    });
                });
            })();
        </script>
    @endif
@endsection
