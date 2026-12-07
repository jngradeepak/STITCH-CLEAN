@extends('layouts.app')

@section('title', __('Service Catalog & Pricing'))

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ __('Service Catalog & Pricing') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('Manage tailoring rates, dry-clean prices, urgent charges, and default karigar wages.') }}</p>
        </div>

        @can('catalog.manage')
            <form method="POST" action="{{ route('catalog.seed-defaults') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                    {{ __('Load Default Services') }}
                </button>
            </form>
        @endcan
    </div>

    <div class="mt-8 grid gap-8 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            @forelse ($categories as $category)
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
                    <div class="flex items-center justify-between border-b border-slate-200 bg-blue-50/50 px-5 py-3">
                        <div>
                            <span class="font-semibold text-slate-900">{{ $category->name }}</span>
                            <span class="ml-2 rounded-full bg-slate-100 px-2.5 py-0.5 text-xs text-slate-600">
                                {{ str_replace('_', ' ', ucfirst($category->service_type)) }}
                            </span>
                        </div>
                        <span class="text-xs text-slate-500">{{ $category->services->count() }} item(s)</span>
                    </div>

                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-4 py-2.5">{{ __('Service') }}</th>
                                <th class="px-4 py-2.5">{{ __('Base') }}</th>
                                <th class="px-4 py-2.5">{{ __('Urgent') }}</th>
                                <th class="px-4 py-2.5">{{ __('Karigar Wage') }}</th>
                                <th class="px-4 py-2.5">{{ __('Days') }}</th>
                                <th class="px-4 py-2.5 text-right">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse ($category->services as $service)
                                <tr>
                                    <td class="px-4 py-2.5 font-medium text-slate-900">{{ $service->name }}</td>
                                    <td class="px-4 py-2.5 font-mono text-slate-700">{{ number_format((float) $service->base_price, 2) }}</td>
                                    <td class="px-4 py-2.5 font-mono text-amber-700">{{ number_format((float) $service->urgent_price, 2) }}</td>
                                    <td class="px-4 py-2.5 font-mono text-slate-600">{{ number_format((float) $service->default_karigar_wage, 2) }}</td>
                                    <td class="px-4 py-2.5 text-slate-600">{{ $service->turnaround_days }}d</td>
                                    <td class="px-4 py-2.5 text-right">
                                        @can('catalog.manage')
                                            <div class="flex items-center justify-end gap-1.5">
                                                <button type="button"
                                                        onclick="toggleEditService({{ $service->id }})"
                                                        class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs text-slate-700 hover:bg-slate-100">
                                                    Edit
                                                </button>
                                                <form method="POST" action="{{ route('catalog.services.toggle', $service) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs {{ $service->status === 'active' ? 'text-blue-700' : 'text-slate-500' }}">
                                                        {{ ucfirst($service->status) }}
                                                    </button>
                                                </form>
                                                <form method="POST" action="{{ route('catalog.services.destroy', $service) }}"
                                                      onsubmit="return confirm('Delete service {{ $service->name }}?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs text-rose-700 hover:bg-rose-100">
                                                        Delete
                                                    </button>
                                                </form>
                                            </div>
                                        @endcan
                                    </td>
                                </tr>
                                @can('catalog.manage')
                                    <tr id="edit-service-{{ $service->id }}" class="hidden bg-slate-50/80">
                                        <td colspan="6" class="px-4 py-3">
                                            <form method="POST" action="{{ route('catalog.services.update', $service) }}" class="grid gap-2 sm:grid-cols-6">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="category_id" value="{{ $category->id }}">
                                                <input type="text" name="name" value="{{ $service->name }}" required
                                                       class="sm:col-span-2 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-900">
                                                <input type="number" step="0.01" min="0" name="base_price" value="{{ $service->base_price }}" required
                                                       placeholder="Base"
                                                       class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs text-slate-900">
                                                <input type="number" step="0.01" min="0" name="urgent_price" value="{{ $service->urgent_price }}" required
                                                       placeholder="Urgent"
                                                       class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs text-slate-900">
                                                <input type="number" step="0.01" min="0" name="default_karigar_wage" value="{{ $service->default_karigar_wage }}" required
                                                       placeholder="Wage"
                                                       class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs text-slate-900">
                                                <div class="flex gap-1.5">
                                                    <input type="number" min="0" name="turnaround_days" value="{{ $service->turnaround_days }}" required
                                                           class="w-16 rounded-lg border border-slate-300 bg-white px-2 py-1.5 font-mono text-xs text-slate-900">
                                                    <button type="submit" class="rounded-lg bg-blue-950 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-900">
                                                        Save
                                                    </button>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                @endcan
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-4 text-center text-xs text-slate-500">No services in this category yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-200 p-8 text-center text-sm text-slate-500">
                    No categories yet. Load default services or create a category on the right.
                </div>
            @endforelse
            @include('partials.pagination', ['paginator' => $categories, 'label' => 'categories', 'perPage' => $perPage])
        </div>

        @can('catalog.manage')
            <div class="space-y-6">
                <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-6">
                    <h2 class="text-base font-semibold text-slate-900">Add Service</h2>
                    <form method="POST" action="{{ route('catalog.services.store') }}" class="mt-4 space-y-3.5">
                        @csrf
                        <div>
                            <label for="category_id" class="block text-sm font-medium text-slate-600">Category</label>
                            <select id="category_id" name="category_id" required
                                    class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                                @foreach ($allCategories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="service_name" class="block text-sm font-medium text-slate-600">Service Name</label>
                            <input id="service_name" name="name" type="text" required placeholder="e.g., Blazer Stitching"
                                   class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="base_price" class="block text-sm font-medium text-slate-600">Base Rate</label>
                                <input id="base_price" name="base_price" type="number" step="0.01" min="0" required
                                       class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                            </div>
                            <div>
                                <label for="urgent_price" class="block text-sm font-medium text-slate-600">Urgent Rate</label>
                                <input id="urgent_price" name="urgent_price" type="number" step="0.01" min="0" required
                                       class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                            </div>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="default_karigar_wage" class="block text-sm font-medium text-slate-600">Karigar Wage</label>
                                <input id="default_karigar_wage" name="default_karigar_wage" type="number" step="0.01" min="0" value="0" required
                                       class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                            </div>
                            <div>
                                <label for="turnaround_days" class="block text-sm font-medium text-slate-600">Turnaround (Days)</label>
                                <input id="turnaround_days" name="turnaround_days" type="number" min="0" value="3" required
                                       class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                            </div>
                        </div>
                        <button type="submit" class="w-full rounded-lg bg-blue-950 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-900">
                            Add Service
                        </button>
                    </form>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-6">
                    <h2 class="text-base font-semibold text-slate-900">Add Category</h2>
                    <form method="POST" action="{{ route('catalog.categories.store') }}" class="mt-4 space-y-3.5">
                        @csrf
                        <div>
                            <label for="cat_name" class="block text-sm font-medium text-slate-600">Category Name</label>
                            <input id="cat_name" name="name" type="text" required placeholder="e.g., Bridal Couture"
                                   class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                        </div>
                        <div>
                            <label for="service_type" class="block text-sm font-medium text-slate-600">Service Type</label>
                            <select id="service_type" name="service_type"
                                    class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                                <option value="tailoring">Tailoring</option>
                                <option value="dry_clean">Dry Cleaning</option>
                                <option value="alteration">Alteration</option>
                            </select>
                        </div>
                        <button type="submit" class="w-full rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                            Create Category
                        </button>
                    </form>
                </div>
            </div>
        @endcan
    </div>

    <script>
        function toggleEditService(id) {
            const row = document.getElementById('edit-service-' + id);
            if (row) {
                row.classList.toggle('hidden');
            }
        }
    </script>
@endsection
