@extends('layouts.app')

@section('title', 'Customers')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Customer Directory</h1>
            <p class="mt-1 text-sm text-slate-500">Fast lookup by mobile number or name, with saved measurements.</p>
        </div>
        @can('customers.manage')
            <a href="{{ route('customers.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-slate-900 shadow-xs hover:bg-blue-700">
                + Add Customer
            </a>
        @endcan
    </div>

    <form method="GET" action="{{ route('customers.index') }}" class="mt-6 flex flex-wrap gap-3">
        <input type="text" name="q" value="{{ $search }}" placeholder="Search by mobile number or customer name..."
               class="w-full max-w-md rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm text-slate-900 placeholder-slate-500 focus:border-blue-600 focus:outline-none">
        <button type="submit" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
            Search
        </button>
        @if ($search !== '')
            <a href="{{ route('customers.index') }}" class="rounded-lg px-3 py-2 text-sm text-slate-500 hover:text-slate-900">Clear</a>
        @endif
    </form>

    <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 bg-blue-50/50 text-xs uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Mobile</th>
                    <th class="px-4 py-3">Saved Measurements</th>
                    <th class="px-4 py-3">Orders</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                @forelse ($customers as $customer)
                    <tr class="hover:bg-white">
                        <td class="px-4 py-3">
                            <a href="{{ route('customers.show', $customer) }}" class="font-medium text-slate-900 hover:text-blue-600">
                                {{ $customer->name }}
                            </a>
                            @if ($customer->address)
                                <div class="text-xs text-slate-500">{{ $customer->address }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 font-mono text-slate-700">{{ $customer->phone }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $customer->measurements_count }} profile(s)</td>
                        <td class="px-4 py-3 text-slate-600">{{ $customer->total_orders }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('customers.show', $customer) }}" class="rounded-lg border border-slate-300 px-3 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                Open Book
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-500">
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
