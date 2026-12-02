<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') — {{ config('app.name', 'Stitch & Clean') }}</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
@php
    $user = auth()->user();
    $isSuperAdmin = $user?->role_type === \App\Modules\AuthTenant\Enums\UserRole::SUPER_ADMIN->value;
    $currentCompany = $isSuperAdmin ? null : $user?->currentCompany;
@endphp
<div class="flex min-h-screen flex-col md:h-screen md:flex-row md:overflow-hidden">
    <aside class="flex w-full flex-col border-b border-blue-800 bg-blue-900 p-5 text-white md:h-full md:w-64 md:shrink-0 md:overflow-y-auto md:border-r md:border-b-0">
        <a href="{{ $isSuperAdmin ? route('admin.dashboard') : route('dashboard') }}" class="flex items-center gap-2.5 text-lg font-bold text-white">
            @if ($currentCompany?->logo_path)
                <img src="{{ asset('storage/' . $currentCompany->logo_path) }}" alt="{{ $currentCompany->name }}"
                     class="h-8 w-8 rounded-lg bg-white object-cover shadow-sm">
            @else
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-white text-xs font-extrabold text-blue-700 shadow-sm">S&amp;C</span>
            @endif
            <span>Stitch &amp; Clean</span>
        </a>

        @if ($isSuperAdmin)
            <div class="mt-4 rounded-xl border border-blue-700/70 bg-blue-950/45 p-3">
                <div class="text-[11px] uppercase tracking-wider text-blue-200/80">Platform Console</div>
                <div class="mt-0.5 font-semibold text-white">Super Admin</div>
                <div class="mt-1 text-xs text-sky-300">{{ strtoupper(config('stitch_clean.deployment_mode', 'saas')) }} Mode</div>
            </div>
        @elseif ($currentCompany)
            <div class="mt-4 rounded-xl border border-blue-700/70 bg-blue-950/45 p-3">
                <div class="text-[11px] uppercase tracking-wider text-blue-200/80">{{ __('Active Shop') }}</div>
                <div class="mt-0.5 font-semibold text-white">{{ $currentCompany->name }}</div>
                <div class="mt-1 text-xs text-sky-300">{{ $currentCompany->currency }} • {{ strtoupper($currentCompany->tax_mode) }}</div>
            </div>
        @endif

        <nav class="mt-6 space-y-1 text-sm">
            @if ($isSuperAdmin)
                <a href="{{ route('admin.dashboard') }}"
                   class="block rounded-lg px-3 py-2 transition {{ request()->routeIs('admin.dashboard') ? 'bg-white text-blue-900 font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800/80 hover:text-white' }}">
                    Platform Overview
                </a>
                <a href="{{ route('admin.tenants.index') }}"
                   class="block rounded-lg px-3 py-2 transition {{ request()->routeIs('admin.tenants.*') ? 'bg-white text-blue-900 font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800/80 hover:text-white' }}">
                    Shops / Tenants
                </a>
                <a href="{{ route('admin.plans.index') }}"
                   class="block rounded-lg px-3 py-2 transition {{ request()->routeIs('admin.plans.*') ? 'bg-white text-blue-900 font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800/80 hover:text-white' }}">
                    SaaS Plans
                </a>
                <a href="{{ route('admin.payments.index') }}"
                   class="block rounded-lg px-3 py-2 transition {{ request()->routeIs('admin.payments.*') ? 'bg-white text-blue-900 font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800/80 hover:text-white' }}">
                    SaaS Payments
                </a>
                <a href="{{ route('admin.settings.edit') }}"
                   class="block rounded-lg px-3 py-2 transition {{ request()->routeIs('admin.settings.*') ? 'bg-white text-blue-900 font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800/80 hover:text-white' }}">
                    Gateway Settings
                </a>
                <a href="{{ url('/') }}" target="_blank"
                   class="block rounded-lg px-3 py-2 text-blue-100 transition hover:bg-blue-800/80 hover:text-white">
                    Public Storefront
                </a>
            @else
                <a href="{{ route('dashboard') }}"
                   class="block rounded-lg px-3 py-2 transition {{ request()->routeIs('dashboard') ? 'bg-white text-blue-900 font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800/80 hover:text-white' }}">
                    {{ __('Dashboard') }}
                </a>
            @if ($user?->can('orders.create'))
                <a href="{{ route('pos.create') }}"
                   class="block rounded-lg px-3 py-2 transition {{ request()->routeIs('pos.*') ? 'bg-white text-blue-900 font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800/80 hover:text-white' }}">
                    {{ __('Counter POS') }}
                </a>
            @endif
            @if ($user?->can('orders.view'))
                <a href="{{ route('orders.index') }}"
                   class="block rounded-lg px-3 py-2 transition {{ request()->routeIs('orders.*') ? 'bg-white text-blue-900 font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800/80 hover:text-white' }}">
                    {{ __('Orders') }}
                </a>
            @endif
            @if ($user?->can('delivery.manage'))
                <a href="{{ route('deliveries.index') }}"
                   class="block rounded-lg px-3 py-2 transition {{ request()->routeIs('deliveries.*') ? 'bg-white text-blue-900 font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800/80 hover:text-white' }}">
                    {{ __('Deliveries') }}
                </a>
            @endif
            @if ($user?->can('workshop.view'))
                <a href="{{ route('workshop.index') }}"
                   class="block rounded-lg px-3 py-2 transition {{ request()->routeIs('workshop.index') ? 'bg-white text-blue-900 font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800/80 hover:text-white' }}">
                    {{ __('Workshop') }}
                </a>
            @endif
            @if ($user?->can('wages.manage'))
                <a href="{{ route('workshop.wages') }}"
                   class="block rounded-lg px-3 py-2 transition {{ request()->routeIs('workshop.wages') ? 'bg-white text-blue-900 font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800/80 hover:text-white' }}">
                    {{ __('Karigar Wages') }}
                </a>
            @endif
            @if ($user?->can('reports.view'))
                <a href="{{ route('reports.index') }}"
                   class="block rounded-lg px-3 py-2 transition {{ request()->routeIs('reports.*') ? 'bg-white text-blue-900 font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800/80 hover:text-white' }}">
                    {{ __('Reports') }}
                </a>
            @endif
            @if ($user?->can('customers.view'))
                <a href="{{ route('customers.index') }}"
                   class="block rounded-lg px-3 py-2 transition {{ request()->routeIs('customers.*') ? 'bg-white text-blue-900 font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800/80 hover:text-white' }}">
                    {{ __('Customers') }}
                </a>
            @endif
            @if ($user?->can('measurements.manage'))
                <a href="{{ route('measurements.templates.index') }}"
                   class="block rounded-lg px-3 py-2 transition {{ request()->routeIs('measurements.*') ? 'bg-white text-blue-900 font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800/80 hover:text-white' }}">
                    {{ __('Measurement Templates') }}
                </a>
            @endif
            @if ($user?->can('catalog.manage'))
                <a href="{{ route('catalog.index') }}"
                   class="block rounded-lg px-3 py-2 transition {{ request()->routeIs('catalog.*') ? 'bg-white text-blue-900 font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800/80 hover:text-white' }}">
                    {{ __('Service Catalog') }}
                </a>
            @endif
            @if ($user?->can('shop.manage'))
                <a href="{{ route('billing.index') }}"
                   class="block rounded-lg px-3 py-2 transition {{ request()->routeIs('billing.*') ? 'bg-white text-blue-900 font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800/80 hover:text-white' }}">
                    {{ __('Billing & Plan') }}
                </a>
                <a href="{{ route('tenant.shop.edit') }}"
                   class="block rounded-lg px-3 py-2 transition {{ request()->routeIs('tenant.shop.*') ? 'bg-white text-blue-900 font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800/80 hover:text-white' }}">
                    {{ __('Shop Settings') }}
                </a>
            @endif
            @if ($user?->can('branches.manage'))
                <a href="{{ route('tenant.branches.index') }}"
                   class="block rounded-lg px-3 py-2 transition {{ request()->routeIs('tenant.branches.*') ? 'bg-white text-blue-900 font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800/80 hover:text-white' }}">
                    {{ __('Branches') }}
                </a>
            @endif
            @if ($user?->can('staff.manage'))
                <a href="{{ route('tenant.staff.index') }}"
                   class="block rounded-lg px-3 py-2 transition {{ request()->routeIs('tenant.staff.*') ? 'bg-white text-blue-900 font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800/80 hover:text-white' }}">
                    {{ __('Staff & Karigars') }}
                </a>
            @endif
            @endif
        </nav>

        <div class="mt-auto pt-8">
            <div class="border-t border-blue-800 pt-4 text-xs text-blue-200">
                <div class="mb-3 flex items-center justify-between gap-2">
                    <span class="text-[11px] uppercase tracking-wider text-blue-200/80">{{ __('Language') }}</span>
                    <div class="flex gap-1">
                        <form method="POST" action="{{ route('locale.switch') }}">
                            @csrf
                            <input type="hidden" name="locale" value="en">
                            <button type="submit" class="rounded px-2 py-0.5 text-[11px] font-semibold {{ app()->getLocale() === 'en' ? 'bg-white text-blue-900' : 'bg-blue-950/40 text-blue-100 hover:bg-blue-800' }}">
                                EN
                            </button>
                        </form>
                        <form method="POST" action="{{ route('locale.switch') }}">
                            @csrf
                            <input type="hidden" name="locale" value="hi">
                            <button type="submit" class="rounded px-2 py-0.5 text-[11px] font-semibold {{ app()->getLocale() === 'hi' ? 'bg-white text-blue-900' : 'bg-blue-950/40 text-blue-100 hover:bg-blue-800' }}">
                                हिं
                            </button>
                        </form>
                    </div>
                </div>
                <div class="font-semibold text-white">{{ $user?->name }}</div>
                <div class="truncate text-blue-200/80">{{ $user?->email }}</div>
                <form method="POST" action="{{ route('logout') }}" class="mt-3">
                    @csrf
                    <button type="submit" class="w-full rounded-lg border border-blue-700 bg-blue-950/35 px-3 py-1.5 text-left text-xs font-medium text-blue-100 transition hover:bg-blue-800 hover:text-white">
                        {{ __('Sign Out') }}
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <main class="min-w-0 flex-1 bg-slate-50 p-6 md:h-full md:overflow-y-auto md:p-8">
        @if (session('status'))
            <div class="mb-6 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm font-medium text-blue-800">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                <ul class="list-disc space-y-1 pl-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>
</body>
</html>
