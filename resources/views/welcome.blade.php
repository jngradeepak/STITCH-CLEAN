@php
    $website = app(\App\Modules\AuthTenant\Services\PlatformSettingsService::class)->website();
    $primaryCtaUrl = $website['hero_primary_cta_url'] !== '' ? $website['hero_primary_cta_url'] : route('register');
    $secondaryCtaUrl = $website['hero_secondary_cta_url'] !== '' ? $website['hero_secondary_cta_url'] : route('login');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $website['site_name'] }} — {{ $website['site_tagline'] }}</title>
    @if ($website['meta_description'] !== '')
        <meta name="description" content="{{ $website['meta_description'] }}">
    @endif
    @if ($website['site_favicon_path'])
        <link rel="icon" href="{{ asset('storage/' . $website['site_favicon_path']) }}">
    @endif
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    {{-- Announcement Message Bar --}}
    @if ($website['announcement_enabled'] && $website['announcement_text'] !== '')
        <div class="bg-blue-950 px-4 py-2 text-center text-xs font-medium text-white">
            <span>{{ $website['announcement_text'] }}</span>
            @if ($website['announcement_link_text'] !== '' && $website['announcement_link_url'] !== '')
                <a href="{{ $website['announcement_link_url'] }}" class="ml-2 font-semibold text-sky-300 underline hover:text-white">
                    {{ $website['announcement_link_text'] }}
                </a>
            @endif
        </div>
    @endif

    {{-- Top Navigation --}}
    <header class="border-b border-slate-200 bg-white/90 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-6 py-4">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5 text-lg font-bold text-slate-900">
                @if ($website['site_logo_path'])
                    <img src="{{ asset('storage/' . $website['site_logo_path']) }}" alt="{{ $website['site_name'] }}"
                         class="h-9 w-auto max-w-28 rounded-xl object-contain">
                @else
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-blue-950 text-xs font-extrabold text-white shadow-sm">{{ $website['site_logo_text'] }}</span>
                @endif
                <span>{{ $website['site_name'] }}</span>
            </a>

            @if ($website['header_nav_links'] !== [])
                <nav class="hidden items-center gap-6 text-sm font-medium text-slate-600 md:flex">
                    @foreach ($website['header_nav_links'] as $navLink)
                        <a href="{{ $navLink['url'] }}" class="hover:text-blue-600">{{ $navLink['label'] }}</a>
                    @endforeach
                </nav>
            @endif

            <div class="flex items-center gap-3">
                @if ($website['header_show_locale'])
                    <div class="hidden items-center rounded-lg border border-slate-200 bg-slate-100 p-0.5 sm:inline-flex">
                        <form method="POST" action="{{ route('locale.switch') }}">
                            @csrf
                            <input type="hidden" name="locale" value="en">
                            <button type="submit" class="rounded-md px-2 py-1 text-[11px] font-semibold transition {{ app()->getLocale() === 'en' ? 'bg-white text-blue-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                                EN
                            </button>
                        </form>
                        <form method="POST" action="{{ route('locale.switch') }}">
                            @csrf
                            <input type="hidden" name="locale" value="hi">
                            <button type="submit" class="rounded-md px-2 py-1 text-[11px] font-semibold transition {{ app()->getLocale() === 'hi' ? 'bg-white text-blue-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                                हिं
                            </button>
                        </form>
                    </div>
                @endif

                @auth
                    @php
                        $dashRoute = auth()->user()?->role_type === \App\Modules\AuthTenant\Enums\UserRole::SUPER_ADMIN->value
                            ? route('admin.dashboard')
                            : route('dashboard');
                    @endphp
                    <a href="{{ $dashRoute }}" class="rounded-lg bg-blue-950 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-900">
                        Open Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        {{ $website['header_login_text'] }}
                    </a>
                    <a href="{{ route('register') }}" class="rounded-lg bg-blue-950 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-900">
                        {{ $website['header_cta_text'] }}
                    </a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Hero Section --}}
    <section class="bg-gradient-to-b from-blue-50 via-white to-slate-50 py-16 sm:py-20">
        <div class="mx-auto max-w-6xl px-6 text-center">
            @if ($website['hero_badge'] !== '')
                <span class="inline-flex items-center rounded-full border border-blue-200 bg-blue-50 px-3.5 py-1 text-xs font-semibold text-blue-700">
                    {{ $website['hero_badge'] }}
                </span>
            @endif
            <h1 class="mx-auto mt-5 max-w-3xl text-4xl font-extrabold tracking-tight text-slate-900 sm:text-5xl">
                {{ $website['hero_title'] }}
            </h1>
            @if ($website['hero_subtitle'] !== '')
                <p class="mx-auto mt-4 max-w-2xl text-base text-slate-600 sm:text-lg">
                    {{ $website['hero_subtitle'] }}
                </p>
            @endif
            <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                <a href="{{ $primaryCtaUrl }}" class="rounded-xl bg-blue-950 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-blue-900">
                    {{ $website['hero_primary_cta_text'] }}
                </a>
                @if ($website['hero_secondary_cta_text'] !== '')
                    <a href="{{ $secondaryCtaUrl }}" class="rounded-xl border border-slate-300 bg-white px-6 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        {{ $website['hero_secondary_cta_text'] }}
                    </a>
                @endif
            </div>
        </div>
    </section>

    {{-- Features Grid --}}
    @if ($website['show_features'])
        <section id="features" class="mx-auto max-w-6xl px-6 py-14">
            <div class="text-center">
                <h2 class="text-2xl font-bold text-slate-900 sm:text-3xl">{{ $website['features_title'] }}</h2>
                @if ($website['features_subtitle'] !== '')
                    <p class="mt-2 text-sm text-slate-600">{{ $website['features_subtitle'] }}</p>
                @endif
            </div>

            <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($website['features_items'] as $feature)
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                        @if ($feature['badge'] !== '')
                            <div class="text-xs font-bold uppercase tracking-wider text-blue-600">{{ $feature['badge'] }}</div>
                        @endif
                        <h3 class="mt-2 text-lg font-semibold text-slate-900">{{ $feature['title'] }}</h3>
                        @if ($feature['description'] !== '')
                            <p class="mt-2 text-sm text-slate-600">{{ $feature['description'] }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Workflows --}}
    @if ($website['show_workflows'])
        <section id="workflows" class="border-y border-slate-200 bg-white py-14">
            <div class="mx-auto grid max-w-6xl gap-8 px-6 lg:grid-cols-2">
                <div class="rounded-2xl border border-blue-100 bg-blue-50/40 p-6">
                    <h3 class="text-lg font-bold text-slate-900">{{ $website['workflow_1_title'] }}</h3>
                    <p class="mt-2 text-sm text-slate-600">{{ $website['workflow_1_description'] }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-6">
                    <h3 class="text-lg font-bold text-slate-900">{{ $website['workflow_2_title'] }}</h3>
                    <p class="mt-2 text-sm text-slate-600">{{ $website['workflow_2_description'] }}</p>
                </div>
            </div>
        </section>
    @endif

    {{-- Pricing --}}
    @if ($website['show_pricing'])
        <section id="pricing" class="mx-auto max-w-6xl px-6 py-16">
            <div class="text-center">
                <h2 class="text-2xl font-bold text-slate-900 sm:text-3xl">{{ $website['pricing_title'] }}</h2>
                @if ($website['pricing_subtitle'] !== '')
                    <p class="mt-2 text-sm text-slate-600">{{ $website['pricing_subtitle'] }}</p>
                @endif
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
                        <a href="{{ route('register') }}" class="mt-6 block rounded-lg bg-blue-950 px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-blue-900">
                            {{ $website['pricing_cta_text'] }}
                        </a>
                    </div>
                @empty
                    <div class="col-span-3 rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
                        Run <code class="font-mono">php artisan db:seed</code> or complete the <a href="{{ route('install.requirements') }}" class="font-semibold text-blue-600 underline">Web Installer</a> to load SaaS plans.
                    </div>
                @endforelse
            </div>
        </section>
    @endif

    {{-- Footer --}}
    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto max-w-6xl px-6 py-10">
            <div class="grid gap-8 md:grid-cols-3">
                <div>
                    <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5 text-base font-bold text-slate-900">
                        @if ($website['site_logo_path'])
                            <img src="{{ asset('storage/' . $website['site_logo_path']) }}" alt="{{ $website['site_name'] }}"
                                 class="h-8 w-auto max-w-24 rounded-lg object-contain">
                        @else
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-blue-950 text-xs font-extrabold text-white">{{ $website['site_logo_text'] }}</span>
                        @endif
                        <span>{{ $website['site_name'] }}</span>
                    </a>
                    @if ($website['footer_description'] !== '')
                        <p class="mt-3 text-xs leading-relaxed text-slate-500">{{ $website['footer_description'] }}</p>
                    @endif
                </div>

                <div>
                    @if ($website['footer_links'] !== [])
                        <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Quick Links</div>
                        <ul class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-xs font-medium text-slate-600">
                            @foreach ($website['footer_links'] as $footerLink)
                                <li>
                                    <a href="{{ $footerLink['url'] }}" class="hover:text-blue-600">{{ $footerLink['label'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div>
                    @if ($website['contact_email'] !== '' || $website['contact_phone'] !== '' || $website['contact_address'] !== '')
                        <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Contact</div>
                        <div class="mt-3 space-y-1.5 text-xs text-slate-600">
                            @if ($website['contact_email'] !== '')
                                <div>Email: <a href="mailto:{{ $website['contact_email'] }}" class="font-medium text-blue-700 hover:underline">{{ $website['contact_email'] }}</a></div>
                            @endif
                            @if ($website['contact_phone'] !== '')
                                <div>Phone: <span class="font-mono font-medium text-slate-800">{{ $website['contact_phone'] }}</span></div>
                            @endif
                            @if ($website['contact_address'] !== '')
                                <div>{{ $website['contact_address'] }}</div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            <div class="mt-8 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-6 text-xs text-slate-500">
                <div>{{ $website['footer_copyright_rendered'] }}</div>
                @if ($website['footer_bottom_note'] !== '')
                    <div>{{ $website['footer_bottom_note'] }}</div>
                @endif
            </div>
        </div>
    </footer>
</body>
</html>
