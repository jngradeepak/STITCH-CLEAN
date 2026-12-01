@extends('layouts.app')

@section('title', 'Service Catalog & Pricing')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white">Service Catalog &amp; Pricing</h1>
            <p class="mt-1 text-sm text-slate-400">Manage tailoring rates, dry-clean prices, urgent charges, and default karigar wages.</p>
        </div>

        @can('catalog.manage')
            <form method="POST" action="{{ route('catalog.seed-defaults') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-slate-700 px-4 py-2 text-sm font-medium text-slate-200 hover:bg-slate-800">
                    Load Default Services
                </button>
            </form>
        @endcan
    </div>

    <div class="mt-8 grid gap-8 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @forelse ($categories as $category)
                <div class="overflow-hidden rounded-2xl border border-slate-800 bg-slate-900/70">
                    <div class="flex items-center justify-between border-b border-slate-800 bg-slate-950/60 px-5 py-3">
                        <div>
                            <span class="font-semibold text-white">{{ $category->name }}</span>
                            <span class="ml-2 rounded-full bg-slate-800 px-2.5 py-0.5 text-xs text-slate-300">
                                {{ str_replace('_', ' ', ucfirst($category->service_type)) }}
                            </span>
                        </div>
                        <span class="text-xs text-slate-400">{{ $category->services->count() }} item(s)</span>
                    </div>

                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-800 text-xs uppercase tracking-wider text-slate-400">
                            <tr>
                                <th class="px-4 py-2.5">Service</th>
                                <th class="px-4 py-2.5">Base</th>
                                <th class="px-4 py-2.5">Urgent</th>
                                <th class="px-4 py-2.5">Karigar Wage</th>
                                <th class="px-4 py-2.5">Days</th>
                                <th class="px-4 py-2.5 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            @forelse ($category->services as $service)
                                <tr>
                                    <td class="px-4 py-2.5 font-medium text-white">{{ $service->name }}</td>
                                    <td class="px-4 py-2.5 font-mono text-slate-200">{{ number_format((float) $service->base_price, 2) }}</td>
                                    <td class="px-4 py-2.5 font-mono text-amber-300">{{ number_format((float) $service->urgent_price, 2) }}</td>
                                    <td class="px-4 py-2.5 font-mono text-slate-300">{{ number_format((float) $service->default_karigar_wage, 2) }}</td>
                                    <td class="px-4 py-2.5 text-slate-300">{{ $service->turnaround_days }}d</td>
                                    <td class="px-4 py-2.5 text-right">
                                        @can('catalog.manage')
                                            <form method="POST" action="{{ route('catalog.services.toggle', $service) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="rounded-lg border border-slate-700 px-2.5 py-1 text-xs {{ $service->status === 'active' ? 'text-emerald-300' : 'text-slate-400' }}">
                                                    {{ ucfirst($service->status) }}
                                                </button>
                                            </form>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-4 text-center text-xs text-slate-400">No services in this category yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-800 p-8 text-center text-sm text-slate-400">
                    No categories yet. Load default services or create a category on the right.
                </div>
            @endforelse
        </div>

        @can('catalog.manage')
            <div class="space-y-6">
                <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-6">
                    <h2 class="text-base font-semibold text-white">Add Service</h2>
                    <form method="POST" action="{{ route('catalog.services.store') }}" class="mt-4 space-y-3.5">
                        @csrf
                        <div>
                            <label for="category_id" class="block text-sm font-medium text-slate-300">Category</label>
                            <select id="category_id" name="category_id" required
                                    class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="service_name" class="block text-sm font-medium text-slate-300">Service Name</label>
                            <input id="service_name" name="name" type="text" required placeholder="e.g., Blazer Stitching"
                                   class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="base_price" class="block text-sm font-medium text-slate-300">Base Rate</label>
                                <input id="base_price" name="base_price" type="number" step="0.01" min="0" required
                                       class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                            </div>
                            <div>
                                <label for="urgent_price" class="block text-sm font-medium text-slate-300">Urgent Rate</label>
                                <input id="urgent_price" name="urgent_price" type="number" step="0.01" min="0" required
                                       class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                            </div>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="default_karigar_wage" class="block text-sm font-medium text-slate-300">Karigar Wage</label>
                                <input id="default_karigar_wage" name="default_karigar_wage" type="number" step="0.01" min="0" value="0" required
                                       class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                            </div>
                            <div>
                                <label for="turnaround_days" class="block text-sm font-medium text-slate-300">Turnaround (Days)</label>
                                <input id="turnaround_days" name="turnaround_days" type="number" min="0" value="3" required
                                       class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                            </div>
                        </div>
                        <button type="submit" class="w-full rounded-lg bg-emerald-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-emerald-400">
                            Add Service
                        </button>
                    </form>
                </div>

                <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-6">
                    <h2 class="text-base font-semibold text-white">Add Category</h2>
                    <form method="POST" action="{{ route('catalog.categories.store') }}" class="mt-4 space-y-3.5">
                        @csrf
                        <div>
                            <label for="cat_name" class="block text-sm font-medium text-slate-300">Category Name</label>
                            <input id="cat_name" name="name" type="text" required placeholder="e.g., Bridal Couture"
                                   class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                        </div>
                        <div>
                            <label for="service_type" class="block text-sm font-medium text-slate-300">Service Type</label>
                            <select id="service_type" name="service_type"
                                    class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                                <option value="tailoring">Tailoring</option>
                                <option value="dry_clean">Dry Cleaning</option>
                                <option value="alteration">Alteration</option>
                            </select>
                        </div>
                        <button type="submit" class="w-full rounded-lg border border-slate-700 px-4 py-2 text-sm font-medium text-slate-200 hover:bg-slate-800">
                            Create Category
                        </button>
                    </form>
                </div>
            </div>
        @endcan
    </div>
@endsection
