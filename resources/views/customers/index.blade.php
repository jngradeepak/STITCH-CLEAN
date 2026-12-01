@extends('layouts.app')

@section('title', 'Customers')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">Customer Directory</h1>
            <p class="mt-1 text-sm text-slate-400">Fast lookup by mobile number or name, with saved measurements.</p>
        </div>
        @can('customers.manage')
            <a href="{{ route('customers.create') }}" class="rounded-lg bg-emerald-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-emerald-400">
                + Add Customer
            </a>
        @endcan
    </div>

    <form method="GET" action="{{ route('customers.index') }}" class="mt-6 flex flex-wrap gap-3">
        <input type="text" name="q" value="{{ $search }}" placeholder="Search by mobile number or customer name..."
               class="w-full max-w-md rounded-lg border border-slate-700 bg-slate-900 px-4 py-2 text-sm text-white placeholder-slate-500 focus:border-emerald-500 focus:outline-none">
        <button type="submit" class="rounded-lg border border-slate-700 bg-slate-900 px-4 py-2 text-sm font-medium text-slate-200 hover:bg-slate-800">
            Search
        </button>
        @if ($search !== '')
            <a href="{{ route('customers.index') }}" class="rounded-lg px-3 py-2 text-sm text-slate-400 hover:text-white">Clear</a>
        @endif
    </form>

    <div class="mt-6 overflow-hidden rounded-2xl border border-slate-800 bg-slate-900/70">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-800 bg-slate-950/60 text-xs uppercase tracking-wider text-slate-400">
                <tr>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Mobile</th>
                    <th class="px-4 py-3">Saved Measurements</th>
                    <th class="px-4 py-3">Orders</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                @forelse ($customers as $customer)
                    <tr class="hover:bg-slate-900">
                        <td class="px-4 py-3">
                            <a href="{{ route('customers.show', $customer) }}" class="font-medium text-white hover:text-emerald-400">
                                {{ $customer->name }}
                            </a>
                            @if ($customer->address)
                                <div class="text-xs text-slate-400">{{ $customer->address }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 font-mono text-slate-200">{{ $customer->phone }}</td>
                        <td class="px-4 py-3 text-slate-300">{{ $customer->measurements_count }} profile(s)</td>
                        <td class="px-4 py-3 text-slate-300">{{ $customer->total_orders }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('customers.show', $customer) }}" class="rounded-lg border border-slate-700 px-3 py-1 text-xs font-medium text-slate-200 hover:bg-slate-800">
                                Open Book
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-400">
                            No customers found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $customers->links() }}
    </div>
@endsection
