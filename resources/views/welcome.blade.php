<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Stitch & Clean') }} — Tailoring, Boutique &amp; Dry Cleaning Platform</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    {{-- Top Navigation --}}
    <header class="border-b border-slate-200 bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5 text-lg font-bold text-slate-900">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-blue-600 text-xs font-extrabold text-white shadow-sm">S&amp;C</span>
                <span>Stitch &amp; Clean</span>
            </a>

            <nav class="hidden items-center gap-6 text-sm font-medium text-slate-600 md:flex">
                <a href="#features" class="hover:text-blue-600">Features</a>
                <a href="#workflows" class="hover:text-blue-600">Workflows</a>
                <a href="#pricing" class="hover:text-blue-600">Pricing</a>
            </nav>

            <div class="flex items-center gap-3">
                @auth
                    @php
                        $dashRoute = auth()->user()?->role_type === \App\Modules\AuthTenant\Enums\UserRole::SUPER_ADMIN->value
                            ? route('admin.dashboard')
                            : route('dashboard');
                    @endphp
                    <a href="{{ $dashRoute }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">
                        Open Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Sign In
                    </a>
                    <a href="{{ route('register') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">
                        Start Free Trial
                    </a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Hero Section --}}
    <section class="bg-gradient-to-b from-blue-50 via-white to-slate-50 py-16 sm:py-20">
        <div class="mx-auto max-w-6xl px-6 text-center">
            <span class="inline-flex items-center rounded-full border border-blue-200 bg-blue-50 px-3.5 py-1 text-xs font-semibold text-blue-700">
                Multi-Tenant SaaS &amp; Self-Hosted • Tailoring + Dry Cleaning
            </span>
            <h1 class="mx-auto mt-5 max-w-3xl text-4xl font-extrabold tracking-tight text-slate-900 sm:text-5xl">
                Every Garment. Every Measurement. Every Order.
            </h1>
            <p class="mx-auto mt-4 max-w-2xl text-base text-slate-600 sm:text-lg">
                Replace paper slips and measurement registers with 30-second Counter POS booking, barcode/QR garment tags, karigar piece-rate wages, thermal receipts, and WhatsApp alerts.
            </p>
            <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                <a href="{{ route('register') }}" class="rounded-xl bg-blue-600 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">
                    Register Your Shop (30-Day Trial)
                </a>
                <a href="{{ route('login') }}" class="rounded-xl border border-slate-300 bg-white px-6 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Sign In to Live Counter
                </a>
            </div>
        </div>
    </section>

    {{-- Features Grid --}}
    <section id="features" class="mx-auto max-w-6xl px-6 py-14">
        <div class="text-center">
            <h2 class="text-2xl font-bold text-slate-900 sm:text-3xl">Built for Tailors, Boutiques &amp; Dry Cleaners</h2>
            <p class="mt-2 text-sm text-slate-600">All counter, workshop, billing, and customer communication tools in one unified platform.</p>
        </div>

        <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="text-xs font-bold uppercase tracking-wider text-blue-600">Counter POS</div>
                <h3 class="mt-2 text-lg font-semibold text-slate-900">30-Second Mixed Booking</h3>
                <p class="mt-2 text-sm text-slate-600">Book tailoring, alteration, and dry-cleaning items in a single bill with instant advance, discount, and GST/Non-GST totals.</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="text-xs font-bold uppercase tracking-wider text-blue-600">Measurement Book</div>
                <h3 class="mt-2 text-lg font-semibold text-slate-900">Templates &amp; Order Snapshots</h3>
                <p class="mt-2 text-sm text-slate-600">Store multiple family profiles per mobile number with design reference photos and immutable order-time snapshots.</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="text-xs font-bold uppercase tracking-wider text-blue-600">Garment Tags</div>
                <h3 class="mt-2 text-lg font-semibold text-slate-900">Code-128 Barcode &amp; QR Labels</h3>
                <p class="mt-2 text-sm text-slate-600">Generate piece-level garment tags (`ORD-1001-1/3`) and scan with a USB scanner or camera to update workshop stages.</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="text-xs font-bold uppercase tracking-wider text-blue-600">Workshop &amp; Karigars</div>
                <h3 class="mt-2 text-lg font-semibold text-slate-900">Piece-Rate Wage Ledger</h3>
                <p class="mt-2 text-sm text-slate-600">Assign cutting/stitching/washing tasks to karigars, track completion, record advance payouts, and settle net balances.</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="text-xs font-bold uppercase tracking-wider text-blue-600">Thermal &amp; PDF</div>
                <h3 class="mt-2 text-lg font-semibold text-slate-900">58mm / 80mm &amp; A4 Invoices</h3>
                <p class="mt-2 text-sm text-slate-600">Print clean thermal bills on USB/Bluetooth printers or download GST-compliant A4/A5 PDF invoices in one click.</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="text-xs font-bold uppercase tracking-wider text-blue-600">WhatsApp &amp; Reports</div>
                <h3 class="mt-2 text-lg font-semibold text-slate-900">English / Hinglish Alerts</h3>
                <p class="mt-2 text-sm text-slate-600">Zero-cost click-to-WhatsApp receipts and Pro automated API alerts, plus daily Cash/UPI and Excel reports.</p>
            </div>
        </div>
    </section>

    {{-- Workflows --}}
    <section id="workflows" class="border-y border-slate-200 bg-white py-14">
        <div class="mx-auto grid max-w-6xl gap-8 px-6 lg:grid-cols-2">
            <div class="rounded-2xl border border-blue-100 bg-blue-50/40 p-6">
                <h3 class="text-lg font-bold text-slate-900">Tailoring &amp; Boutique Workflow</h3>
                <p class="mt-2 text-sm text-slate-600">Booked &rarr; In Cutting &rarr; Stitching &rarr; Trial Ready &rarr; Finishing / Press &rarr; Ready (Rack #) &rarr; Delivered.</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-6">
                <h3 class="text-lg font-bold text-slate-900">Dry Cleaning &amp; Laundry Workflow</h3>
                <p class="mt-2 text-sm text-slate-600">Pre-wash stain photo check &rarr; Tag &amp; Sort &rarr; Washing / Dry Clean &rarr; Steam Ironing &rarr; Packed / Ready &rarr; Delivered.</p>
            </div>
        </div>
    </section>

    {{-- Pricing --}}
    <section id="pricing" class="mx-auto max-w-6xl px-6 py-16">
        <div class="text-center">
            <h2 class="text-2xl font-bold text-slate-900 sm:text-3xl">Simple SaaS Pricing</h2>
            <p class="mt-2 text-sm text-slate-600">Start with a 30-day free trial. Upgrade anytime via Razorpay or Stripe.</p>
        </div>

        <div class="mt-10 grid gap-6 md:grid-cols-3">
            @forelse ($plans as $plan)
                <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">{{ $plan->name }}</h3>
                        <div class="mt-3 font-mono text-3xl font-bold text-blue-600">
                            &#8377;{{ number_format((float) $plan->price_inr, 0) }}
                            <span class="text-xs font-normal text-slate-500">/ {{ $plan->billing_cycle }} (or ${{ number_format((float) $plan->price_usd, 0) }})</span>
                        </div>
                        <ul class="mt-5 space-y-2 text-sm text-slate-600">
                            <li>Up to {{ $plan->max_branches }} Branch(es)</li>
                            <li>{{ $plan->max_monthly_orders ? $plan->max_monthly_orders . ' Orders / month' : 'Unlimited Monthly Orders' }}</li>
                            <li>{{ $plan->whatsapp_api_enabled ? 'Automated WhatsApp API + Click-to-Send' : 'Click-to-WhatsApp Alerts' }}</li>
                            <li>Thermal Receipts &amp; Barcode/QR Tags</li>
                        </ul>
                    </div>
                    <a href="{{ route('register') }}" class="mt-6 block rounded-lg bg-blue-600 px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-blue-700">
                        Start 30-Day Trial
                    </a>
                </div>
            @empty
                <div class="col-span-3 rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
                    Run <code class="font-mono">php artisan db:seed</code> or complete the <a href="{{ route('install.requirements') }}" class="font-semibold text-blue-600 underline">Web Installer</a> to load SaaS plans.
                </div>
            @endforelse
        </div>
    </section>

    <footer class="border-t border-slate-200 bg-white py-6 text-center text-xs text-slate-500">
        &copy; {{ date('Y') }} {{ config('app.name', 'Stitch & Clean') }}. Built with Laravel {{ app()->version() }}.
    </footer>
</body>
</html>
