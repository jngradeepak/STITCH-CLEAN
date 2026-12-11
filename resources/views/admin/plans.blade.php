@extends('layouts.app')

@section('title', __('SaaS Plans') . ' — ' . __('Super Admin'))

@section('content')
    <div class="grid gap-8 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">{{ __('SaaS Subscription Plans') }}</h1>
                    <p class="mt-1 text-sm text-slate-500">
                        {{ __('Configure monthly/annual pricing in your active SaaS Currency') }}
                        (<span class="font-mono font-semibold text-blue-700">{{ $saasCurrency }}</span>)
                        — <a href="{{ route('admin.settings.edit') }}" class="text-blue-600 underline hover:text-blue-800">{{ __('Change Currency') }}</a>
                    </p>
                </div>
            </div>

            <div class="mt-6 space-y-4">
                @foreach ($plans as $plan)
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="text-lg font-bold text-slate-900">{{ $plan->name }}</span>
                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $plan->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $plan->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </div>
                                <div class="mt-1 font-mono text-xs text-slate-500">
                                    slug: {{ $plan->slug }} • {{ ucfirst($plan->billing_cycle) }} •
                                    <span class="font-semibold text-blue-700">{{ $settingsService->formatSaasPrice($plan->priceForCurrency($saasCurrency), $saasCurrency) }} ({{ $saasCurrency }})</span>
                                    @if ($saasCurrency !== 'INR' && (float) $plan->price_inr > 0)
                                        • Razorpay INR: &#8377;{{ number_format((float) $plan->price_inr, 0) }}
                                    @endif
                                </div>
                                <div class="mt-1 text-xs text-slate-600">
                                    Max Branches: {{ $plan->max_branches }} •
                                    Monthly Orders: {{ $plan->max_monthly_orders ?? 'Unlimited' }} •
                                    WhatsApp API: {{ $plan->whatsapp_api_enabled ? 'Yes' : 'No' }} •
                                    Subscribers: {{ $plan->subscriptions_count }}
                                </div>
                            </div>

                            <form method="POST" action="{{ route('admin.plans.toggle', $plan) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                                    {{ $plan->is_active ? 'Disable' : 'Enable' }}
                                </button>
                            </form>
                        </div>

                        <form method="POST" action="{{ route('admin.plans.update', $plan) }}" class="mt-4 flex flex-wrap items-end gap-3 border-t border-slate-100 pt-3">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label for="plan_price_{{ $plan->id }}" class="block text-[11px] font-medium text-slate-500">
                                    Price ({{ $saasCurrency }})
                                </label>
                                <input id="plan_price_{{ $plan->id }}" name="price" type="number" step="0.01" min="0" required
                                       value="{{ $plan->priceForCurrency($saasCurrency) }}"
                                       class="mt-1 w-32 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs text-slate-900">
                            </div>
                            @if ($saasCurrency !== 'INR')
                                <div>
                                    <label for="plan_price_inr_{{ $plan->id }}" class="block text-[11px] font-medium text-slate-500">
                                        INR (Razorpay Optional)
                                    </label>
                                    <input id="plan_price_inr_{{ $plan->id }}" name="price_inr" type="number" step="0.01" min="0"
                                           value="{{ (float) $plan->price_inr }}"
                                           class="mt-1 w-32 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs text-slate-900">
                                </div>
                            @endif
                            <button type="submit" class="rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-100">
                                {{ __('Update Price') }}
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs h-fit">
            <h2 class="text-lg font-semibold text-slate-900">{{ __('Create New Plan') }}</h2>
            <form method="POST" action="{{ route('admin.plans.store') }}" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label for="name" class="block text-xs font-medium text-slate-600">Plan Name</label>
                    <input id="name" name="name" type="text" required placeholder="Growth Annual"
                           class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                </div>
                <div class="{{ $saasCurrency !== 'INR' ? 'grid grid-cols-2 gap-3' : '' }}">
                    <div>
                        <label for="price" class="block text-xs font-medium text-slate-600">Price ({{ $saasCurrency }})</label>
                        <input id="price" name="price" type="number" step="0.01" min="0" required value="199"
                               class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900">
                    </div>
                    @if ($saasCurrency !== 'INR')
                        <div>
                            <label for="price_inr" class="block text-xs font-medium text-slate-600">Price (INR Optional)</label>
                            <input id="price_inr" name="price_inr" type="number" step="0.01" min="0" value="0"
                                   class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900">
                        </div>
                    @endif
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="billing_cycle" class="block text-xs font-medium text-slate-600">Billing Cycle</label>
                        <select id="billing_cycle" name="billing_cycle" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                            <option value="monthly">Monthly</option>
                            <option value="annual">Annual</option>
                        </select>
                    </div>
                    <div>
                        <label for="max_branches" class="block text-xs font-medium text-slate-600">Max Branches</label>
                        <input id="max_branches" name="max_branches" type="number" min="1" value="1" required
                               class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900">
                    </div>
                </div>
                <div>
                    <label for="max_monthly_orders" class="block text-xs font-medium text-slate-600">Max Monthly Orders (Blank = Unlimited)</label>
                    <input id="max_monthly_orders" name="max_monthly_orders" type="number" min="1"
                           class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900">
                </div>
                <label class="flex items-center gap-2 text-xs text-slate-700">
                    <input type="checkbox" name="whatsapp_api_enabled" value="1" class="rounded border-slate-300 text-blue-600">
                    Enable Automated WhatsApp API
                </label>
                <button type="submit" class="w-full rounded-lg bg-blue-950 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-900">
                    {{ __('Create Plan') }}
                </button>
            </form>
        </div>
    </div>
@endsection
