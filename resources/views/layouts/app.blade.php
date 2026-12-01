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
<body class="min-h-screen bg-slate-950 text-slate-100 antialiased">
@php
    $user = auth()->user();
    $currentCompany = $user?->currentCompany;
@endphp
<div class="flex min-h-screen flex-col md:h-screen md:flex-row md:overflow-hidden">
    <aside class="flex w-full flex-col border-b border-slate-800 bg-slate-900/90 p-5 md:h-full md:w-64 md:shrink-0 md:overflow-y-auto md:border-r md:border-b-0">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 text-lg font-bold text-white">
            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-500/20 text-xs font-bold text-emerald-400 ring-1 ring-emerald-500/30">S&amp;C</span>
            <span>Stitch &amp; Clean</span>
        </a>

        @if ($currentCompany)
            <div class="mt-4 rounded-xl border border-slate-800 bg-slate-950/70 p-3">
                <div class="text-xs uppercase tracking-wider text-slate-500">Active Shop</div>
                <div class="mt-0.5 font-semibold text-white">{{ $currentCompany->name }}</div>
                <div class="mt-1 text-xs text-emerald-400">{{ $currentCompany->currency }} • {{ strtoupper($currentCompany->tax_mode) }}</div>
            </div>
        @endif

        @if ($user?->can('orders.view') || $user?->can('workshop.view'))
            <form method="GET" action="{{ route('tags.scan') }}" class="mt-4">
                <input type="text" name="code" placeholder="Scan Tag / Order #..."
                       class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-1.5 font-mono text-xs text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none">
            </form>
        @endif

        <nav class="mt-6 space-y-1 text-sm">
            <a href="{{ route('dashboard') }}"
               class="block rounded-lg px-3 py-2 {{ request()->routeIs('dashboard') ? 'bg-emerald-500/15 text-emerald-300 font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                Dashboard
            </a>
            @if ($user?->can('orders.create'))
                <a href="{{ route('pos.create') }}"
                   class="block rounded-lg px-3 py-2 {{ request()->routeIs('pos.*') ? 'bg-emerald-500/15 text-emerald-300 font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                    Counter POS
                </a>
            @endif
            @if ($user?->can('orders.view'))
                <a href="{{ route('orders.index') }}"
                   class="block rounded-lg px-3 py-2 {{ request()->routeIs('orders.*') ? 'bg-emerald-500/15 text-emerald-300 font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                    Orders
                </a>
            @endif
            @if ($user?->can('workshop.view'))
                <a href="{{ route('workshop.index') }}"
                   class="block rounded-lg px-3 py-2 {{ request()->routeIs('workshop.index') ? 'bg-emerald-500/15 text-emerald-300 font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                    Workshop
                </a>
            @endif
            @if ($user?->can('wages.manage'))
                <a href="{{ route('workshop.wages') }}"
                   class="block rounded-lg px-3 py-2 {{ request()->routeIs('workshop.wages') ? 'bg-emerald-500/15 text-emerald-300 font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                    Karigar Wages
                </a>
            @endif
            @if ($user?->can('reports.view'))
                <a href="{{ route('reports.index') }}"
                   class="block rounded-lg px-3 py-2 {{ request()->routeIs('reports.*') ? 'bg-emerald-500/15 text-emerald-300 font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                    Reports
                </a>
            @endif
            @if ($user?->can('customers.view'))
                <a href="{{ route('customers.index') }}"
                   class="block rounded-lg px-3 py-2 {{ request()->routeIs('customers.*') ? 'bg-emerald-500/15 text-emerald-300 font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                    Customers
                </a>
            @endif
            @if ($user?->can('measurements.manage'))
                <a href="{{ route('measurements.templates.index') }}"
                   class="block rounded-lg px-3 py-2 {{ request()->routeIs('measurements.*') ? 'bg-emerald-500/15 text-emerald-300 font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                    Measurement Templates
                </a>
            @endif
            @if ($user?->can('catalog.manage'))
                <a href="{{ route('catalog.index') }}"
                   class="block rounded-lg px-3 py-2 {{ request()->routeIs('catalog.*') ? 'bg-emerald-500/15 text-emerald-300 font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                    Service Catalog
                </a>
            @endif
            @if ($user?->can('shop.manage'))
                <a href="{{ route('billing.index') }}"
                   class="block rounded-lg px-3 py-2 {{ request()->routeIs('billing.*') ? 'bg-emerald-500/15 text-emerald-300 font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                    Billing &amp; Plan
                </a>
                <a href="{{ route('tenant.shop.edit') }}"
                   class="block rounded-lg px-3 py-2 {{ request()->routeIs('tenant.shop.*') ? 'bg-emerald-500/15 text-emerald-300 font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                    Shop Settings
                </a>
            @endif
            @if ($user?->can('branches.manage'))
                <a href="{{ route('tenant.branches.index') }}"
                   class="block rounded-lg px-3 py-2 {{ request()->routeIs('tenant.branches.*') ? 'bg-emerald-500/15 text-emerald-300 font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                    Branches
                </a>
            @endif
            @if ($user?->can('staff.manage'))
                <a href="{{ route('tenant.staff.index') }}"
                   class="block rounded-lg px-3 py-2 {{ request()->routeIs('tenant.staff.*') ? 'bg-emerald-500/15 text-emerald-300 font-medium' : 'text-slate-300 hover:bg-slate-800' }}">
                    Staff &amp; Karigars
                </a>
            @endif
        </nav>

        <div class="mt-auto pt-8">
            <div class="border-t border-slate-800 pt-4 text-xs text-slate-400">
                <div class="font-medium text-slate-200">{{ $user?->name }}</div>
                <div class="truncate">{{ $user?->email }}</div>
                <form method="POST" action="{{ route('logout') }}" class="mt-3">
                    @csrf
                    <button type="submit" class="w-full rounded-lg border border-slate-700 px-3 py-1.5 text-left text-xs font-medium text-slate-300 hover:bg-slate-800">
                        Sign Out
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <main class="min-w-0 flex-1 p-6 md:h-full md:overflow-y-auto md:p-8">
        @if (session('status'))
            <div class="mb-6 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-300">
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
