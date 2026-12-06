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
    $userRoleLabel = \App\Modules\AuthTenant\Enums\UserRole::tryFrom((string) $user?->role_type)?->label()
        ?? ucfirst(str_replace('_', ' ', (string) ($user?->role_type ?? 'User')));
    $userInitials = collect(explode(' ', trim((string) ($user?->name ?? 'U'))))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('') ?: 'U';

    $readyFromKarigarItems = collect();
    if (! $isSuperAdmin && $currentCompany && ($user?->can('wages.manage') || $user?->can('orders.update_status'))) {
        $readyFromKarigarItems = \App\Modules\OrdersPOS\Models\OrderItem::query()
            ->with(['assignments' => fn ($q) => $q->where('status', 'completed')->with('karigar')->latest('id')])
            ->where('status', \App\Modules\OrdersPOS\Enums\OrderStatus::FINISHING_IRONING->value)
            ->whereHas('assignments', fn ($q) => $q->where('status', 'completed'))
            ->latest('updated_at')
            ->limit(6)
            ->get();
    }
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
            @if ($user?->can('delivery.manage') || (! $isSuperAdmin && $currentCompany && \App\Modules\OrdersPOS\Models\Order::query()->where('assigned_to', $user?->id)->exists()))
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
            <a href="{{ route('workshop.my-wages') }}"
               class="block rounded-lg px-3 py-2 transition {{ request()->routeIs('workshop.my-wages') ? 'bg-white text-blue-900 font-semibold shadow-sm' : 'text-blue-100 hover:bg-blue-800/80 hover:text-white' }}">
                {{ __('My Salary / Wages') }}
            </a>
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
    </aside>

    <div class="flex min-w-0 flex-1 flex-col bg-slate-50 md:h-full md:overflow-hidden">
        <header class="sticky top-0 z-30 flex shrink-0 items-center justify-between gap-4 border-b border-slate-200 bg-white px-4 py-2.5 sm:px-6 md:px-8">
            <div class="flex min-w-0 items-center gap-3">
                <div class="truncate text-sm font-semibold text-slate-700">
                    @yield('title', 'Dashboard')
                </div>
                @if (! $isSuperAdmin && $user?->can('orders.create') && ! request()->routeIs('pos.*'))
                    <a href="{{ route('pos.create') }}"
                       class="hidden rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-blue-700 sm:inline-flex">
                        + {{ __('New Order') }}
                    </a>
                @endif
            </div>

            <div class="flex items-center gap-2.5 sm:gap-3">
                {{-- Language Switcher --}}
                <div class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-100 p-0.5">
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

                {{-- Karigar Completed Notifications --}}
                @if (! $isSuperAdmin && ($user?->can('wages.manage') || $user?->can('orders.update_status')))
                    <details class="relative" data-topbar-dropdown>
                        <summary class="relative flex h-9 w-9 cursor-pointer list-none items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 transition hover:border-blue-300 hover:bg-blue-50/50 hover:text-blue-700">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            @if ($readyFromKarigarItems->isNotEmpty())
                                <span class="absolute -top-1 -right-1 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white">
                                    {{ $readyFromKarigarItems->count() }}
                                </span>
                            @endif
                        </summary>

                        <div class="absolute right-0 z-40 mt-2 w-80 rounded-2xl border border-slate-200 bg-white p-3 shadow-lg">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                                <span class="text-xs font-semibold uppercase tracking-wider text-slate-600">Karigar Completed</span>
                                <a href="{{ route('workshop.index') }}" class="text-xs font-medium text-blue-600 hover:underline">Open Workshop</a>
                            </div>
                            <div class="mt-2 max-h-64 space-y-2 overflow-y-auto">
                                @forelse ($readyFromKarigarItems as $doneItem)
                                    @php $lastJob = $doneItem->assignments->first(); @endphp
                                    <a href="{{ route('workshop.index') }}" class="block rounded-xl border border-slate-100 bg-slate-50 p-2.5 text-xs transition hover:border-blue-200 hover:bg-blue-50/40">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-mono font-bold text-blue-600">{{ $doneItem->item_tag_code }}</span>
                                            <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">Done</span>
                                        </div>
                                        <div class="mt-1 font-medium text-slate-900">{{ $doneItem->garment_name }}</div>
                                        @if ($lastJob)
                                            <div class="mt-0.5 text-[11px] text-slate-500">
                                                {{ $lastJob->karigar?->name ?? 'Worker' }} completed {{ str_replace('_', ' ', $lastJob->stage) }}
                                            </div>
                                        @endif
                                    </a>
                                @empty
                                    <div class="py-4 text-center text-xs text-slate-500">
                                        No pending completed jobs waiting review.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </details>
                @endif

                {{-- User Profile Dropdown --}}
                <details class="relative" data-topbar-dropdown>
                    <summary class="flex cursor-pointer list-none items-center gap-2.5 rounded-full border border-slate-200 bg-white py-1 pr-3 pl-1 transition hover:border-blue-300 hover:bg-slate-50">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-blue-600 text-xs font-bold text-white">
                            {{ $userInitials }}
                        </span>
                        <div class="hidden text-left sm:block">
                            <div class="max-w-36 truncate text-xs font-semibold leading-tight text-slate-900">{{ $user?->name }}</div>
                            <div class="max-w-36 truncate text-[11px] leading-tight text-slate-500">{{ $userRoleLabel }}</div>
                        </div>
                        <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </summary>

                    <div class="absolute right-0 z-40 mt-2 w-64 rounded-2xl border border-slate-200 bg-white p-2 shadow-lg">
                        <div class="border-b border-slate-100 px-3 py-2.5">
                            <div class="truncate text-sm font-semibold text-slate-900">{{ $user?->name }}</div>
                            <div class="truncate text-xs text-slate-500">{{ $user?->email }}</div>
                            <span class="mt-1.5 inline-block rounded-full bg-blue-50 px-2 py-0.5 text-[11px] font-semibold text-blue-700">
                                {{ $userRoleLabel }}
                            </span>
                        </div>

                        <div class="my-1.5 space-y-0.5 text-xs">
                            <a href="{{ $isSuperAdmin ? route('admin.dashboard') : route('dashboard') }}"
                               class="block rounded-lg px-3 py-2 font-medium text-slate-700 hover:bg-slate-100">
                                {{ __('Dashboard') }}
                            </a>
                            @if (! $isSuperAdmin && $user?->can('workshop.view'))
                                <a href="{{ route('workshop.index') }}"
                                   class="block rounded-lg px-3 py-2 font-medium text-slate-700 hover:bg-slate-100">
                                    {{ __('Workshop') }}
                                </a>
                            @endif
                            @if (! $isSuperAdmin && $user?->can('shop.manage'))
                                <a href="{{ route('tenant.shop.edit') }}"
                                   class="block rounded-lg px-3 py-2 font-medium text-slate-700 hover:bg-slate-100">
                                    {{ __('Shop Settings') }}
                                </a>
                                <a href="{{ route('billing.index') }}"
                                   class="block rounded-lg px-3 py-2 font-medium text-slate-700 hover:bg-slate-100">
                                    {{ __('Billing & Plan') }}
                                </a>
                            @endif
                        </div>

                        <div class="border-t border-slate-100 pt-1.5">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-xs font-semibold text-rose-600 transition hover:bg-rose-50">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                    </svg>
                                    <span>{{ __('Sign Out') }}</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </details>
            </div>
        </header>

        <main class="min-w-0 flex-1 p-6 md:overflow-y-auto md:p-8">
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
</div>
<script>
    (function () {
        const dropdowns = document.querySelectorAll('[data-topbar-dropdown]');
        dropdowns.forEach((dd) => {
            dd.addEventListener('toggle', () => {
                if (dd.open) {
                    dropdowns.forEach((other) => {
                        if (other !== dd) other.removeAttribute('open');
                    });
                }
            });
        });
        document.addEventListener('click', (e) => {
            dropdowns.forEach((dd) => {
                if (dd.open && !dd.contains(e.target)) {
                    dd.removeAttribute('open');
                }
            });
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                dropdowns.forEach((dd) => dd.removeAttribute('open'));
            }
        });
    })();
</script>
</body>
</html>
