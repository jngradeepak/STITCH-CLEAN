@extends('layouts.app')

@section('title', __('Orders'))

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ __('Orders') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('Search by order number, garment tag code, customer name, or mobile.') }}</p>
        </div>
        @can('orders.create')
            <a href="{{ route('pos.create') }}" class="rounded-lg bg-blue-950 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-900">
                + {{ __('Book Order (POS)') }}
            </a>
        @endcan
    </div>

    <form method="GET" action="{{ route('orders.index') }}" class="mt-6 flex flex-wrap gap-3">
        <input type="hidden" name="per_page" value="{{ $perPage }}">
        <input type="text" name="q" value="{{ $search }}" placeholder="{{ __('ORD-1001, tag code, customer, or mobile...') }}"
               class="w-full max-w-sm rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm text-slate-900 placeholder-slate-500 focus:border-blue-950 focus:outline-none">
        <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
            <option value="">{{ __('All Statuses') }}</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected($statusFilter === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        @if (isset($branches) && $branches->count() > 1)
            <select name="branch_id" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                <option value="">{{ __('All Branches') }}</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected(($branchId ?? 0) === $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
        @endif
        <button type="submit" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
            {{ __('Filter') }}
        </button>
    </form>

    <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 bg-blue-50/50 text-xs uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-4 py-3">{{ __('Order #') }}</th>
                    <th class="px-4 py-3">{{ __('Customer') }}</th>
                    <th class="px-4 py-3">{{ __('Items') }}</th>
                    <th class="px-4 py-3">{{ __('Delivery') }}</th>
                    <th class="px-4 py-3">{{ __('Total / Due') }}</th>
                    <th class="px-4 py-3">{{ __('Status') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('Action') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($orders as $order)
                    @php $statusEnum = $order->statusEnum(); @endphp
                    <tr class="hover:bg-white">
                        <td class="px-4 py-3">
                            <a href="{{ route('orders.show', $order) }}" class="font-mono font-semibold text-slate-900 hover:text-blue-600">
                                {{ $order->order_number }}
                            </a>
                            @if ($order->is_urgent)
                                <span class="ml-1 rounded bg-rose-50 px-1.5 py-0.5 text-[10px] font-bold uppercase text-rose-700 ring-1 ring-rose-200">{{ __('Urgent') }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="text-slate-900">{{ $order->customer?->name }}</div>
                            <div class="font-mono text-xs text-slate-500">{{ $order->customer?->phone }}</div>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $order->items->count() }} {{ __('item(s)') }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $order->delivery_date?->format('d M Y') ?? '-' }}</td>
                        <td class="px-4 py-3 font-mono">
                            <div class="text-slate-900">{{ number_format((float) $order->total_amount, 2) }}</div>
                            @if ((float) $order->balance_amount > 0)
                                <div class="text-xs text-amber-700">{{ __('Due:') }} {{ number_format((float) $order->balance_amount, 2) }}</div>
                            @else
                                <div class="text-xs text-blue-600">{{ __('Paid') }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $statusEnum->badgeClasses() }}">
                                {{ $statusEnum->label() }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                @if (auth()->user()?->can('orders.create') || auth()->user()?->can('orders.update_status'))
                                    <a href="{{ route('orders.edit', $order) }}" class="rounded-lg border border-blue-200 bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-100">
                                        {{ __('Edit') }}
                                    </a>
                                @endif
                                <a href="{{ route('orders.show', $order) }}" class="rounded-lg border border-slate-300 px-3 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                    {{ __('Open') }}
                                </a>
                                @can('orders.delete')
                                    <form method="POST" action="{{ route('orders.destroy', $order) }}" class="inline-block"
                                          onsubmit="return confirm('{{ __('Delete order') }} {{ addslashes($order->order_number) }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                                            {{ __('Delete') }}
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-slate-500">{{ __('No orders booked yet.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.pagination', ['paginator' => $orders, 'label' => 'orders', 'perPage' => $perPage])
@endsection
