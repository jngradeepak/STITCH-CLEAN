@extends('layouts.app')

@section('title', __('Branches'))

@section('content')
    <div class="grid gap-8 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <h1 class="text-2xl font-bold text-slate-900">{{ __('Branches') }}</h1>
            <p class="mt-1 text-sm text-slate-500">
                {{ __('Plan limit:') }} {{ $company->activeSubscription?->plan?->max_branches ?? 1 }} {{ __('branch(es)') }}
            </p>

            <div class="mt-6 space-y-3">
                @foreach ($branches as $branch)
                    <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white shadow-xs p-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-semibold text-slate-900">{{ $branch->name }}</span>
                                @if ($branch->is_default)
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs text-slate-600">{{ __('Default') }}</span>
                                @endif
                                @if ($activeBranchId === $branch->id)
                                    <span class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700">{{ __('Active') }}</span>
                                @endif
                            </div>
                            <div class="mt-1 text-xs text-slate-500">
                                {{ $branch->phone ?? __('No phone') }} • {{ $branch->address ?? __('No address') }}
                            </div>
                        </div>

                        @if ($activeBranchId !== $branch->id)
                            <form method="POST" action="{{ route('tenant.branches.switch', $branch) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                    {{ __('Switch Here') }}
                                </button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-6">
            <h2 class="text-base font-semibold text-slate-900">{{ __('Add Branch') }}</h2>
            <form method="POST" action="{{ route('tenant.branches.store') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="name" class="block text-sm font-medium text-slate-600">{{ __('Branch Name') }}</label>
                    <input id="name" name="name" type="text" required
                           class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                </div>
                <div>
                    <label for="phone" class="block text-sm font-medium text-slate-600">{{ __('Phone') }}</label>
                    <input id="phone" name="phone" type="text"
                           class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                </div>
                <div>
                    <label for="address" class="block text-sm font-medium text-slate-600">{{ __('Address') }}</label>
                    <textarea id="address" name="address" rows="2"
                              class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900"></textarea>
                </div>
                <button type="submit" class="w-full rounded-lg bg-blue-950 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-900">
                    {{ __('Create Branch') }}
                </button>
            </form>
        </div>
    </div>
@endsection
