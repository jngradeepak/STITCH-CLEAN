@extends('layouts.app')

@section('title', __('Shops / Tenants') . ' — ' . __('Super Admin'))

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ __('Shops & Tenants') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('Search shops, suspend/reactivate accounts, or manually assign subscription plans.') }}</p>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.tenants.index') }}" class="mt-6 flex flex-wrap gap-3">
        <input type="hidden" name="per_page" value="{{ $perPage }}">
        <input type="text" name="q" value="{{ $search }}" placeholder="{{ __('Search shop name, slug, or phone...') }}"
               class="w-full max-w-sm rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm text-slate-900 placeholder-slate-500 focus:border-blue-950 focus:outline-none">
        <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
            <option value="">{{ __('All Statuses') }}</option>
            <option value="active" @selected($statusFilter === 'active')>{{ __('Active') }}</option>
            <option value="suspended" @selected($statusFilter === 'suspended')>{{ __('Suspended') }}</option>
        </select>
        <button type="submit" class="rounded-lg bg-blue-950 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-900">
            {{ __('Filter') }}
        </button>
    </form>

    <div class="mt-6 overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-xs">
        <table class="w-full min-w-[820px] text-left text-sm">
            <thead class="border-b border-slate-200 bg-blue-50/50 text-xs uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-4 py-3">{{ __('Shop') }}</th>
                    <th class="px-4 py-3">{{ __('Stats') }}</th>
                    <th class="px-4 py-3">{{ __('Current Plan') }}</th>
                    <th class="px-4 py-3">{{ __('Status') }}</th>
                    <th class="px-4 py-3">{{ __('Assign Plan') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('Action') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($companies as $company)
                    <tr>
                        <td class="px-4 py-3">
                            <div class="font-semibold text-slate-900">{{ $company->name }}</div>
                            <div class="font-mono text-xs text-slate-500">{{ $company->slug }} • {{ $company->phone ?? '-' }}</div>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-600">
                            {{ $company->branches_count }} branches • {{ $company->users_count }} staff • {{ $company->orders_count }} orders
                        </td>
                        <td class="px-4 py-3">
                            @if ($company->activeSubscription)
                                <div class="font-medium text-blue-700">{{ $company->activeSubscription->plan?->name }}</div>
                                <div class="text-xs text-slate-500">
                                    {{ ucfirst($company->activeSubscription->status) }} • Exp {{ $company->activeSubscription->ends_at?->format('d M Y') ?? '-' }}
                                </div>
                            @else
                                <span class="text-xs text-slate-400">No subscription</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $company->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                {{ ucfirst($company->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('admin.tenants.assign-plan', $company) }}" class="flex items-center gap-2">
                                @csrf
                                <select name="plan_id" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs text-slate-900">
                                    @foreach ($plans as $plan)
                                        <option value="{{ $plan->id }}">{{ $plan->name }}</option>
                                    @endforeach
                                </select>
                                <input type="hidden" name="currency" value="{{ $company->currency === 'USD' ? 'USD' : 'INR' }}">
                                <button type="submit" class="rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-100">
                                    {{ __('Assign') }}
                                </button>
                            </form>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="{{ route('admin.tenants.toggle-status', $company) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="rounded-lg border px-3 py-1.5 text-xs font-semibold {{ $company->status === 'active' ? 'border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100' : 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                    {{ $company->status === 'active' ? __('Suspend') : __('Activate') }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-slate-500">{{ __('No shops found.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.pagination', ['paginator' => $companies, 'label' => 'shops', 'perPage' => $perPage])
@endsection
