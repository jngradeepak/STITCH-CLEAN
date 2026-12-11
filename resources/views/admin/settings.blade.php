@extends('layouts.app')

@section('title', __('Payment Gateways & Platform Settings') . ' — ' . __('Super Admin'))

@section('content')
    <div class="w-full">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">{{ __('Payment Gateways & Platform Settings') }}</h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ __('Configure Razorpay, Stripe, WhatsApp Cloud API, and SaaS/Self-Hosted deployment mode. Secrets stay masked and keep their existing value if left blank.') }}
                </p>
                @include('admin._settings-nav')
            </div>
        </div>

        <form method="POST" action="{{ route('admin.settings.update') }}" class="mt-6 space-y-6">
            @csrf
            @method('PUT')

            {{-- Razorpay Settings --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Razorpay (INR / UPI / Cards)</h2>
                        <p class="text-xs text-slate-500">Used for shop SaaS upgrades in Indian Rupees.</p>
                    </div>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ ($configured['razorpay_key'] && $configured['razorpay_secret']) ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                        {{ ($configured['razorpay_key'] && $configured['razorpay_secret']) ? 'Configured' : 'Not Configured' }}
                    </span>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="razorpay_key" class="block text-sm font-medium text-slate-600">Razorpay Key ID</label>
                        <input id="razorpay_key" name="razorpay_key" type="text" value="{{ old('razorpay_key', $razorpayKey) }}"
                               placeholder="rzp_live_xxxxxxxxxxxx"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 font-mono text-sm text-slate-900">
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <label for="razorpay_secret" class="block text-sm font-medium text-slate-600">Razorpay Key Secret</label>
                            <span class="text-[11px] {{ $configured['razorpay_secret'] ? 'text-emerald-600' : 'text-slate-400' }}">
                                {{ $configured['razorpay_secret'] ? 'Saved' : 'Not set' }}
                            </span>
                        </div>
                        <input id="razorpay_secret" name="razorpay_secret" type="password"
                               placeholder="{{ $configured['razorpay_secret'] ? 'Leave blank to keep existing secret' : 'Enter Razorpay secret' }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 font-mono text-sm text-slate-900">
                    </div>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <div class="flex items-center justify-between">
                            <label for="razorpay_webhook_secret" class="block text-sm font-medium text-slate-600">Razorpay Webhook Secret</label>
                            <span class="text-[11px] {{ $configured['razorpay_webhook_secret'] ? 'text-emerald-600' : 'text-slate-400' }}">
                                {{ $configured['razorpay_webhook_secret'] ? 'Saved' : 'Not set' }}
                            </span>
                        </div>
                        <input id="razorpay_webhook_secret" name="razorpay_webhook_secret" type="password"
                               placeholder="{{ $configured['razorpay_webhook_secret'] ? 'Leave blank to keep existing webhook secret' : 'Enter webhook secret' }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 font-mono text-sm text-slate-900">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-600">Razorpay Webhook URL</label>
                        <input type="text" readonly value="{{ route('api.v1.webhooks.razorpay') }}"
                               onclick="this.select()"
                               class="mt-1.5 w-full rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 font-mono text-xs text-slate-600">
                    </div>
                </div>
            </section>

            {{-- Stripe Settings --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Stripe (Global Multi-Currency Cards)</h2>
                        <p class="text-xs text-slate-500">Used for international Stripe Checkout sessions in your selected SaaS Currency.</p>
                    </div>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $configured['stripe_secret'] ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                        {{ $configured['stripe_secret'] ? 'Configured' : 'Not Configured' }}
                    </span>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="stripe_key" class="block text-sm font-medium text-slate-600">Stripe Publishable Key</label>
                        <input id="stripe_key" name="stripe_key" type="text" value="{{ old('stripe_key', $stripeKey) }}"
                               placeholder="pk_live_xxxxxxxxxxxx"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 font-mono text-sm text-slate-900">
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <label for="stripe_secret" class="block text-sm font-medium text-slate-600">Stripe Secret Key</label>
                            <span class="text-[11px] {{ $configured['stripe_secret'] ? 'text-emerald-600' : 'text-slate-400' }}">
                                {{ $configured['stripe_secret'] ? 'Saved' : 'Not set' }}
                            </span>
                        </div>
                        <input id="stripe_secret" name="stripe_secret" type="password"
                               placeholder="{{ $configured['stripe_secret'] ? 'Leave blank to keep existing secret' : 'sk_live_xxxxxxxxxxxx' }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 font-mono text-sm text-slate-900">
                    </div>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <div class="flex items-center justify-between">
                            <label for="stripe_webhook_secret" class="block text-sm font-medium text-slate-600">Stripe Webhook Signing Secret</label>
                            <span class="text-[11px] {{ $configured['stripe_webhook_secret'] ? 'text-emerald-600' : 'text-slate-400' }}">
                                {{ $configured['stripe_webhook_secret'] ? 'Saved' : 'Not set' }}
                            </span>
                        </div>
                        <input id="stripe_webhook_secret" name="stripe_webhook_secret" type="password"
                               placeholder="{{ $configured['stripe_webhook_secret'] ? 'Leave blank to keep existing webhook secret' : 'whsec_xxxxxxxxxxxx' }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 font-mono text-sm text-slate-900">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-600">Stripe Webhook URL</label>
                        <input type="text" readonly value="{{ route('api.v1.webhooks.stripe') }}"
                               onclick="this.select()"
                               class="mt-1.5 w-full rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 font-mono text-xs text-slate-600">
                    </div>
                </div>
            </section>

            {{-- Deployment Mode & WhatsApp Cloud API --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-lg font-semibold text-slate-900">Edition Mode &amp; WhatsApp Cloud API</h2>
                    <p class="text-xs text-slate-500">Switch between Multi-Tenant SaaS limits or Self-Hosted standalone mode, and set global WhatsApp API credentials.</p>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="saas_currency" class="block text-sm font-medium text-slate-600">{{ __('SaaS Pricing Currency') }}</label>
                        <select id="saas_currency" name="saas_currency"
                                class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                            @foreach ($currencies as $code => $label)
                                <option value="{{ $code }}" @selected(old('saas_currency', $saasCurrency) === $code)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-[11px] text-slate-500">Displayed on your landing pricing cards, billing page, and Stripe Checkout.</p>
                    </div>

                    <div>
                        <label for="deployment_mode" class="block text-sm font-medium text-slate-600">Deployment Mode</label>
                        <select id="deployment_mode" name="deployment_mode"
                                class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                            <option value="saas" @selected(old('deployment_mode', $deploymentMode) === 'saas')>Multi-Tenant SaaS (Plan Limits Active)</option>
                            <option value="self_hosted" @selected(old('deployment_mode', $deploymentMode) === 'self_hosted')>Self-Hosted Standalone (No SaaS Limits)</option>
                        </select>
                    </div>

                    <div>
                        <label for="self_hosted_license_key" class="block text-sm font-medium text-slate-600">Self-Hosted License Key (Optional)</label>
                        <input id="self_hosted_license_key" name="self_hosted_license_key" type="text"
                               value="{{ old('self_hosted_license_key', $selfHostedLicenseKey) }}"
                               placeholder="SC-LICENSE-XXXX"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 font-mono text-sm text-slate-900">
                    </div>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="whatsapp_api_url" class="block text-sm font-medium text-slate-600">WhatsApp Cloud API Endpoint</label>
                        <input id="whatsapp_api_url" name="whatsapp_api_url" type="url"
                               value="{{ old('whatsapp_api_url', $whatsappApiUrl) }}"
                               placeholder="https://graph.facebook.com/v20.0/PHONE_ID/messages"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 font-mono text-sm text-slate-900">
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <label for="whatsapp_api_token" class="block text-sm font-medium text-slate-600">WhatsApp Bearer Token</label>
                            <span class="text-[11px] {{ $configured['whatsapp_api_token'] ? 'text-emerald-600' : 'text-slate-400' }}">
                                {{ $configured['whatsapp_api_token'] ? 'Saved' : 'Not set' }}
                            </span>
                        </div>
                        <input id="whatsapp_api_token" name="whatsapp_api_token" type="password"
                               placeholder="{{ $configured['whatsapp_api_token'] ? 'Leave blank to keep existing token' : 'EAAG...' }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 font-mono text-sm text-slate-900">
                    </div>
                </div>
            </section>

            <div class="flex justify-end">
                <button type="submit" class="rounded-lg bg-blue-950 px-6 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-blue-900">
                    {{ __('Save Gateway & Platform Settings') }}
                </button>
            </div>
        </form>
    </div>
@endsection
