<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') — {{ config('app.name', 'Stitch & Clean') }}</title>
    @php $headWebsite = app(\App\Modules\AuthTenant\Services\PlatformSettingsService::class)->website(); @endphp
    @if ($headWebsite['site_favicon_path'])
        <link rel="icon" href="{{ asset('storage/' . $headWebsite['site_favicon_path']) }}">
    @endif
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
@php
    $website = app(\App\Modules\AuthTenant\Services\PlatformSettingsService::class)->website();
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

    if ($isSuperAdmin) {
        $sidebarGroups = [
            [
                'heading' => __('Platform'),
                'items' => [
                    [
                        'label' => __('Platform Overview'),
                        'href' => route('admin.dashboard'),
                        'active' => request()->routeIs('admin.dashboard'),
                        'icon' => 'dashboard',
                    ],
                    [
                        'label' => __('Shops / Tenants'),
                        'href' => route('admin.tenants.index'),
                        'active' => request()->routeIs('admin.tenants.*'),
                        'icon' => 'branches',
                    ],
                    [
                        'label' => __('SaaS Plans'),
                        'href' => route('admin.plans.index'),
                        'active' => request()->routeIs('admin.plans.*'),
                        'icon' => 'billing',
                    ],
                    [
                        'label' => __('SaaS Payments'),
                        'href' => route('admin.payments.index'),
                        'active' => request()->routeIs('admin.payments.*'),
                        'icon' => 'wages',
                    ],
                ],
            ],
            [
                'heading' => __('Configuration'),
                'items' => [
                    [
                        'label' => __('Gateway Settings'),
                        'href' => route('admin.settings.edit'),
                        'active' => request()->routeIs('admin.settings.*'),
                        'icon' => 'settings',
                    ],
                    [
                        'label' => __('Website Settings'),
                        'href' => route('admin.website-settings.edit'),
                        'active' => request()->routeIs('admin.website-settings.*'),
                        'icon' => 'globe',
                    ],
                    [
                        'label' => __('SMTP Settings'),
                        'href' => route('admin.smtp-settings.edit'),
                        'active' => request()->routeIs('admin.smtp-settings.*'),
                        'icon' => 'mail',
                    ],
                    [
                        'label' => __('Public Storefront'),
                        'href' => url('/'),
                        'active' => false,
                        'icon' => 'storefront',
                        'external' => true,
                    ],
                ],
            ],
        ];
    } else {
        $canViewDeliveries = $user?->can('delivery.manage')
            || ($currentCompany && \App\Modules\OrdersPOS\Models\Order::query()->where('assigned_to', $user?->id)->exists());

        $sidebarGroups = array_values(array_filter([
            [
                'heading' => __('Operations'),
                'items' => array_values(array_filter([
                    [
                        'label' => __('Dashboard'),
                        'href' => route('dashboard'),
                        'active' => request()->routeIs('dashboard'),
                        'icon' => 'dashboard',
                    ],
                    $user?->can('orders.create') ? [
                        'label' => __('Counter POS'),
                        'href' => route('pos.create'),
                        'active' => request()->routeIs('pos.*'),
                        'icon' => 'pos',
                    ] : null,
                    $user?->can('orders.view') ? [
                        'label' => __('Orders'),
                        'href' => route('orders.index'),
                        'active' => request()->routeIs('orders.*'),
                        'icon' => 'orders',
                    ] : null,
                    $canViewDeliveries ? [
                        'label' => __('Deliveries'),
                        'href' => route('deliveries.index'),
                        'active' => request()->routeIs('deliveries.*'),
                        'icon' => 'deliveries',
                    ] : null,
                ])),
            ],
            [
                'heading' => __('Workshop & Payroll'),
                'items' => array_values(array_filter([
                    $user?->can('workshop.view') ? [
                        'label' => __('Workshop'),
                        'href' => route('workshop.index'),
                        'active' => request()->routeIs('workshop.index'),
                        'icon' => 'workshop',
                    ] : null,
                    $user?->can('wages.manage') ? [
                        'label' => __('Karigar Wages'),
                        'href' => route('workshop.wages'),
                        'active' => request()->routeIs('workshop.wages'),
                        'icon' => 'wages',
                    ] : null,
                    [
                        'label' => __('My Salary / Wages'),
                        'href' => route('workshop.my-wages'),
                        'active' => request()->routeIs('workshop.my-wages'),
                        'icon' => 'my-wages',
                    ],
                    $user?->can('reports.view') ? [
                        'label' => __('Reports'),
                        'href' => route('reports.index'),
                        'active' => request()->routeIs('reports.*'),
                        'icon' => 'reports',
                    ] : null,
                ])),
            ],
            [
                'heading' => __('CRM & Catalog'),
                'items' => array_values(array_filter([
                    $user?->can('customers.view') ? [
                        'label' => __('Customers'),
                        'href' => route('customers.index'),
                        'active' => request()->routeIs('customers.*'),
                        'icon' => 'customers',
                    ] : null,
                    $user?->can('measurements.manage') ? [
                        'label' => __('Measurement Templates'),
                        'href' => route('measurements.templates.index'),
                        'active' => request()->routeIs('measurements.*'),
                        'icon' => 'measurements',
                    ] : null,
                    $user?->can('catalog.manage') ? [
                        'label' => __('Service Catalog'),
                        'href' => route('catalog.index'),
                        'active' => request()->routeIs('catalog.*'),
                        'icon' => 'catalog',
                    ] : null,
                ])),
            ],
            [
                'heading' => __('Administration'),
                'items' => array_values(array_filter([
                    $user?->can('shop.manage') ? [
                        'label' => __('Billing & Plan'),
                        'href' => route('billing.index'),
                        'active' => request()->routeIs('billing.*'),
                        'icon' => 'billing',
                    ] : null,
                    $user?->can('shop.manage') ? [
                        'label' => __('Shop Settings'),
                        'href' => route('tenant.shop.edit'),
                        'active' => request()->routeIs('tenant.shop.*'),
                        'icon' => 'settings',
                    ] : null,
                    $user?->can('branches.manage') ? [
                        'label' => __('Branches'),
                        'href' => route('tenant.branches.index'),
                        'active' => request()->routeIs('tenant.branches.*'),
                        'icon' => 'branches',
                    ] : null,
                    $user?->can('staff.manage') ? [
                        'label' => __('Staff & Karigars'),
                        'href' => route('tenant.staff.index'),
                        'active' => request()->routeIs('tenant.staff.*'),
                        'icon' => 'staff',
                    ] : null,
                ])),
            ],
        ], fn (array $group): bool => $group['items'] !== []));
    }
@endphp
<div class="flex min-h-screen flex-col md:h-screen md:flex-row md:overflow-hidden">
    <aside class="flex w-full flex-col border-b border-slate-800/80 bg-gradient-to-b from-slate-950 via-blue-950 to-[#0d2254] text-white md:h-full md:w-[264px] md:shrink-0 md:border-r md:border-b-0">
        <div class="shrink-0 border-b border-white/10 px-4 pt-4 pb-4">
            <div class="flex items-center justify-between gap-2">
                <a href="{{ $isSuperAdmin ? route('admin.dashboard') : route('dashboard') }}" class="group flex items-center gap-3">
                    @if ($currentCompany?->logo_path)
                        <img src="{{ asset('storage/' . $currentCompany->logo_path) }}" alt="{{ $currentCompany->name }}"
                             class="h-9 w-9 rounded-xl bg-white object-cover shadow-md shadow-black/25 ring-2 ring-white/15">
                    @elseif ($website['site_logo_path'])
                        <img src="{{ asset('storage/' . $website['site_logo_path']) }}" alt="{{ $website['site_name'] }}"
                             class="h-9 w-9 rounded-xl bg-white object-contain p-0.5 shadow-md shadow-black/25 ring-2 ring-white/15">
                    @else
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-white text-xs font-extrabold tracking-tight text-blue-700 shadow-md shadow-black/25 ring-2 ring-white/15 transition group-hover:scale-[1.03]">{{ $website['site_logo_text'] }}</span>
                    @endif
                    <div class="min-w-0">
                        <div class="truncate text-[15px] font-bold tracking-tight text-white">{{ $website['site_name'] }}</div>
                        <div class="truncate text-[10px] font-medium tracking-wide text-blue-200/70">{{ $website['site_tagline'] }}</div>
                    </div>
                </a>

                <button type="button"
                        id="mobile-sidebar-toggle"
                        aria-controls="sidebar-nav-panel"
                        aria-expanded="false"
                        aria-label="Toggle navigation menu"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-white/15 bg-white/10 text-blue-100 transition hover:bg-white/20 md:hidden">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                    </svg>
                </button>
            </div>

            @if ($isSuperAdmin)
                <div class="mt-3.5 rounded-xl border border-white/10 bg-white/[0.06] px-3 py-2.5 shadow-inner shadow-black/10">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[10px] font-semibold uppercase tracking-[0.12em] text-blue-200/70">{{ __('Platform Console') }}</span>
                        <span class="inline-flex h-2 w-2 rounded-full bg-emerald-400 ring-2 ring-emerald-400/25"></span>
                    </div>
                    <div class="mt-1 truncate text-sm font-semibold text-white">{{ __('Super Admin') }}</div>
                    <div class="mt-1.5 flex flex-wrap gap-1.5">
                        <span class="rounded-md bg-white/10 px-2 py-0.5 text-[10px] font-semibold tracking-wide text-sky-200">
                            {{ strtoupper(config('stitch_clean.deployment_mode', 'saas')) }} MODE
                        </span>
                    </div>
                </div>
            @elseif ($currentCompany)
                <div class="mt-3.5 rounded-xl border border-white/10 bg-white/[0.06] px-3 py-2.5 shadow-inner shadow-black/10">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[10px] font-semibold uppercase tracking-[0.12em] text-blue-200/70">{{ __('Active Shop') }}</span>
                        <span class="inline-flex h-2 w-2 rounded-full bg-emerald-400 ring-2 ring-emerald-400/25" title="Active"></span>
                    </div>
                    <div class="mt-1 truncate text-sm font-semibold text-white">{{ $currentCompany->name }}</div>
                    <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                        <span class="rounded-md bg-white/10 px-2 py-0.5 text-[10px] font-semibold tracking-wide text-sky-200">
                            {{ $currentCompany->currency }}
                        </span>
                        <span class="rounded-md bg-white/10 px-2 py-0.5 text-[10px] font-semibold tracking-wide text-blue-100/90">
                            {{ $currentCompany->taxEnabled() ? strtoupper($currentCompany->taxLabel()) : 'NO TAX' }}
                        </span>
                    </div>
                </div>
            @endif
        </div>

        <nav id="sidebar-nav-panel" class="sidebar-scroll hidden flex-1 space-y-5 overflow-y-auto px-3 py-4 md:block">
            @foreach ($sidebarGroups as $group)
                <div>
                    <div class="px-3 pb-1.5 text-[10px] font-semibold uppercase tracking-[0.14em] text-blue-300/55">
                        {{ $group['heading'] }}
                    </div>
                    <div class="space-y-1">
                        @foreach ($group['items'] as $item)
                            @php
                                $isActive = $item['active'];
                                $isExternal = ! empty($item['external']);
                            @endphp
                            <a href="{{ $item['href'] }}"
                               @if ($isExternal) target="_blank" rel="noopener noreferrer" @endif
                               class="group flex items-center justify-between gap-2.5 rounded-xl px-3 py-2 text-[13px] transition-all duration-150 {{ $isActive ? 'bg-white font-semibold text-slate-900 shadow-md shadow-black/25' : 'font-medium text-slate-300 hover:bg-white/[0.08] hover:text-white' }}">
                                <span class="flex min-w-0 items-center gap-3">
                                    @include('layouts._sidebar-icon', [
                                        'name' => $item['icon'],
                                        'class' => 'h-[18px] w-[18px] shrink-0 transition-colors ' . ($isActive ? 'text-blue-950' : 'text-slate-400 group-hover:text-sky-300'),
                                    ])
                                    <span class="truncate">{{ $item['label'] }}</span>
                                </span>
                                @if ($isActive)
                                    <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-blue-950"></span>
                                @elseif ($isExternal)
                                    <span class="text-[10px] text-slate-400 group-hover:text-sky-300">&nearr;</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>

        <div class="hidden shrink-0 border-t border-white/10 px-3 py-2.5 md:block">
            <a href="{{ route('profile.edit') }}"
               class="group flex items-center justify-between gap-2 rounded-xl px-2 py-1.5 transition hover:bg-white/[0.08]">
                <div class="flex min-w-0 items-center gap-2.5">
                    <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-white/10 text-[11px] font-bold text-sky-200 ring-1 ring-white/15">
                        {{ $userInitials }}
                    </span>
                    <div class="min-w-0">
                        <div class="truncate text-xs font-medium text-white/90 group-hover:text-white">{{ $user?->name }}</div>
                        <div class="truncate text-[10px] text-blue-200/65">{{ $userRoleLabel }}</div>
                    </div>
                </div>
                <span class="text-[10px] font-medium text-blue-200/60 group-hover:text-sky-300">{{ __('My Profile') }}</span>
            </a>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col bg-slate-50 md:h-full md:overflow-hidden">
        <header class="sticky top-0 z-30 flex shrink-0 items-center justify-between gap-4 border-b border-slate-200 bg-white px-4 py-2.5 sm:px-6 md:px-8">
            <div class="flex min-w-0 items-center gap-3">
                <div class="truncate text-sm font-semibold text-slate-700">
                    @yield('title', __('Dashboard'))
                </div>
                @if (! $isSuperAdmin && $user?->can('orders.create') && ! request()->routeIs('pos.*'))
                    <a href="{{ route('pos.create') }}"
                       class="hidden rounded-lg bg-blue-950 px-3 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-blue-900 sm:inline-flex">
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
                                <span class="text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('Karigar Completed') }}</span>
                                <a href="{{ route('workshop.index') }}" class="text-xs font-medium text-blue-600 hover:underline">{{ __('Open Workshop') }}</a>
                            </div>
                            <div class="mt-2 max-h-64 space-y-2 overflow-y-auto">
                                @forelse ($readyFromKarigarItems as $doneItem)
                                    @php $lastJob = $doneItem->assignments->first(); @endphp
                                    <a href="{{ route('workshop.index') }}" class="block rounded-xl border border-slate-100 bg-slate-50 p-2.5 text-xs transition hover:border-blue-200 hover:bg-blue-50/40">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-mono font-bold text-blue-600">{{ $doneItem->item_tag_code }}</span>
                                            <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">{{ __('Done') }}</span>
                                        </div>
                                        <div class="mt-1 font-medium text-slate-900">{{ $doneItem->garment_name }}</div>
                                        @if ($lastJob)
                                            <div class="mt-0.5 text-[11px] text-slate-500">
                                                {{ $lastJob->karigar?->name ?? __('Worker') }} — {{ __(str_replace('_', ' ', $lastJob->stage)) }}
                                            </div>
                                        @endif
                                    </a>
                                @empty
                                    <div class="py-4 text-center text-xs text-slate-500">
                                        {{ __('No pending completed jobs waiting review.') }}
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </details>
                @endif

                {{-- User Profile Dropdown --}}
                <details class="relative" data-topbar-dropdown>
                    <summary class="flex cursor-pointer list-none items-center gap-2.5 rounded-full border border-slate-200 bg-white py-1 pr-3 pl-1 transition hover:border-blue-300 hover:bg-slate-50">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-blue-950 text-xs font-bold text-white">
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
                            <a href="{{ route('profile.edit') }}"
                               class="block rounded-lg px-3 py-2 font-medium text-slate-700 hover:bg-slate-100">
                                {{ __('My Profile') }}
                            </a>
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
        const mobileToggle = document.getElementById('mobile-sidebar-toggle');
        const sidebarNav = document.getElementById('sidebar-nav-panel');
        if (mobileToggle && sidebarNav) {
            mobileToggle.addEventListener('click', () => {
                const isHidden = sidebarNav.classList.toggle('hidden');
                mobileToggle.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
            });
        }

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
