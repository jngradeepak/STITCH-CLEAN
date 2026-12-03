@extends('layouts.app')

@section('title', $customer->name . ' — Measurement Book')

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-6">
        <div>
            <a href="{{ route('customers.index') }}" class="text-sm text-slate-500 hover:text-slate-900">&larr; Back to Customers</a>
            <h1 class="mt-2 text-2xl font-bold text-slate-900">{{ $customer->name }}</h1>
            <p class="mt-1 text-sm text-slate-600">
                <span class="font-mono">{{ $customer->phone }}</span>
                @if ($customer->alternate_phone)
                    • Alt: <span class="font-mono">{{ $customer->alternate_phone }}</span>
                @endif
                @if ($customer->address)
                    • {{ $customer->address }}
                @endif
            </p>
            @if ($customer->notes)
                <p class="mt-2 text-xs text-amber-700">Note: {{ $customer->notes }}</p>
            @endif
        </div>

        <div class="flex flex-wrap gap-2">
            @can('orders.create')
                <a href="{{ route('pos.create', ['customer_id' => $customer->id]) }}"
                   class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-700">
                    + Book Order
                </a>
            @endcan
            @can('customers.manage')
                <a href="{{ route('customers.edit', $customer) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                    Edit Customer
                </a>
                <form method="POST" action="{{ route('customers.destroy', $customer) }}"
                      onsubmit="return confirm('Delete customer {{ $customer->name }}?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-100">
                        Delete
                    </button>
                </form>
            @endcan
        </div>
    </div>

    <div class="mt-8 grid gap-8 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            <h2 class="text-lg font-semibold text-slate-900">Saved Measurement Profiles</h2>

            @forelse ($customer->measurements as $measurement)
                <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3">
                        <div>
                            <span class="font-semibold text-slate-900">{{ $measurement->template?->garment_name ?? 'Custom Garment' }}</span>
                            <span class="ml-2 rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700">
                                {{ $measurement->profile_label }}
                            </span>
                            <span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600">
                                {{ $measurement->unit }}
                            </span>
                        </div>
                        <div class="flex items-center gap-3 text-xs text-slate-500">
                            <span>Updated {{ $measurement->updated_at?->format('d M Y') }}</span>
                            @can('measurements.manage')
                                <form method="POST" action="{{ route('customers.measurements.destroy', [$customer, $measurement]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:underline">Delete</button>
                                </form>
                            @endcan
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-2.5 sm:grid-cols-3 md:grid-cols-4">
                        @foreach (($measurement->measurements_json ?? []) as $field => $val)
                            <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                                <div class="text-xs text-slate-500">{{ $field }}</div>
                                <div class="mt-0.5 font-mono text-sm font-semibold text-slate-900">{{ $val }} {{ $measurement->unit }}</div>
                            </div>
                        @endforeach
                    </div>

                    @if ($measurement->notes)
                        <p class="mt-3 text-xs text-slate-600">Style Notes: {{ $measurement->notes }}</p>
                    @endif

                    @if (!empty($measurement->reference_photos_json))
                        <div class="mt-4 flex flex-wrap gap-2">
                            @foreach ($measurement->reference_photos_json as $photoPath)
                                <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($photoPath) }}" target="_blank" class="block overflow-hidden rounded-lg border border-slate-300">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($photoPath) }}" alt="Design Reference" class="h-16 w-16 object-cover">
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-200 p-8 text-center text-sm text-slate-500">
                    No measurements recorded yet for this customer. Use the form on the right to add the first measurement profile.
                </div>
            @endforelse

            {{-- Repeat Order History --}}
            <div class="pt-4">
                <h2 class="text-lg font-semibold text-slate-900">Order History ({{ $customerOrders->total() }})</h2>
                <div class="mt-3 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-4 py-2.5">Order</th>
                                <th class="px-4 py-2.5">Date</th>
                                <th class="px-4 py-2.5">Delivery</th>
                                <th class="px-4 py-2.5">Status</th>
                                <th class="px-4 py-2.5 text-right">Total</th>
                                <th class="px-4 py-2.5 text-right">Due</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse ($customerOrders as $order)
                                @php $orderStatus = $order->statusEnum(); @endphp
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-4 py-2.5">
                                        <a href="{{ route('orders.show', $order) }}" class="font-mono font-semibold text-blue-600 hover:underline">
                                            {{ $order->order_number }}
                                        </a>
                                        <span class="ml-1 text-xs text-slate-400">({{ $order->items_count }})</span>
                                    </td>
                                    <td class="px-4 py-2.5 text-xs text-slate-600">{{ $order->order_date?->format('d M Y') }}</td>
                                    <td class="px-4 py-2.5 text-xs text-slate-600">{{ $order->delivery_date?->format('d M Y') ?? '-' }}</td>
                                    <td class="px-4 py-2.5">
                                        <span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $orderStatus->badgeClasses() }}">
                                            {{ $orderStatus->label() }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-2.5 text-right font-mono text-slate-900">{{ number_format((float) $order->total_amount, 2) }}</td>
                                    <td class="px-4 py-2.5 text-right font-mono {{ (float) $order->balance_amount > 0 ? 'font-semibold text-amber-700' : 'text-slate-500' }}">
                                        {{ number_format((float) $order->balance_amount, 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-6 text-center text-xs text-slate-500">No orders placed by this customer yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @include('partials.pagination', ['paginator' => $customerOrders, 'label' => 'orders', 'perPage' => $perPage])
            </div>
        </div>

        @can('measurements.manage')
            <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-6">
                <h2 class="text-base font-semibold text-slate-900">Add Measurement</h2>

                @if ($templates->isEmpty())
                    <p class="mt-3 text-sm text-slate-500">
                        No templates found. <a href="{{ route('measurements.templates.index') }}" class="text-blue-600 underline">Create or load default templates</a> first.
                    </p>
                @else
                    <form method="POST" action="{{ route('customers.measurements.store', $customer) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                        @csrf
                        <div>
                            <label for="template_id" class="block text-sm font-medium text-slate-600">Garment Template</label>
                            <select id="template_id" name="template_id"
                                    class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                                @foreach ($templates as $template)
                                    <option value="{{ $template->id }}"
                                            data-unit="{{ $template->unit }}"
                                            data-fields='@json($template->fields_json)'>
                                        {{ $template->garment_name }} ({{ ucfirst($template->category) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="profile_label" class="block text-sm font-medium text-slate-600">Profile For</label>
                                <input id="profile_label" name="profile_label" type="text" value="Self" required
                                       placeholder="Self / Son / Wife"
                                       class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                            </div>
                            <div>
                                <label for="unit" class="block text-sm font-medium text-slate-600">Unit</label>
                                <select id="unit" name="unit"
                                        class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                                    <option value="in">Inches (in)</option>
                                    <option value="cm">Centimeters (cm)</option>
                                </select>
                            </div>
                        </div>

                        <div id="measurement-fields" class="grid grid-cols-2 gap-2.5"></div>

                        <div>
                            <label for="measurement_notes" class="block text-sm font-medium text-slate-600">Fit &amp; Style Notes</label>
                            <textarea id="measurement_notes" name="notes" rows="2" placeholder="Collar style, pocket, fitting..."
                                      class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900"></textarea>
                        </div>

                        <div>
                            <label for="photos" class="block text-sm font-medium text-slate-600">Design Reference Photos (Optional)</label>
                            <input id="photos" name="photos[]" type="file" multiple accept="image/*"
                                   class="mt-1 block w-full text-xs text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-blue-700">
                        </div>

                        <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-blue-700">
                            Save Measurement Profile
                        </button>
                    </form>

                    <script>
                        (function () {
                            const select = document.getElementById('template_id');
                            const unitSelect = document.getElementById('unit');
                            const container = document.getElementById('measurement-fields');

                            function renderFields() {
                                const option = select.options[select.selectedIndex];
                                const fields = JSON.parse(option.dataset.fields || '[]');
                                unitSelect.value = option.dataset.unit || 'in';
                                container.innerHTML = '';

                                fields.forEach((field) => {
                                    const wrapper = document.createElement('div');
                                    const label = document.createElement('label');
                                    label.className = 'block text-xs font-medium text-slate-500';
                                    label.textContent = field;

                                    const input = document.createElement('input');
                                    input.type = 'text';
                                    input.name = `measurements[${field}]`;
                                    input.placeholder = '0.0';
                                    input.className = 'mt-1 w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm font-mono text-slate-900';

                                    wrapper.appendChild(label);
                                    wrapper.appendChild(input);
                                    container.appendChild(wrapper);
                                });
                            }

                            select.addEventListener('change', renderFields);
                            renderFields();
                        })();
                    </script>
                @endif
            </div>
        @endcan
    </div>
@endsection
