@extends('layouts.app')

@section('title', __('Customers'))

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ __('Customer Directory') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('Fast lookup by mobile number or name, with saved measurements.') }}</p>
        </div>
        @can('customers.manage')
            <button type="button" id="open-add-customer-modal"
                    class="rounded-lg bg-blue-950 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-900">
                + {{ __('Add Customer') }}
            </button>
        @endcan
    </div>

    <form method="GET" action="{{ route('customers.index') }}" class="mt-6 flex flex-wrap items-center gap-3">
        <input type="text" name="q" value="{{ $search }}" placeholder="{{ __('Search by mobile number or customer name...') }}"
               class="w-full max-w-md rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm text-slate-900 placeholder-slate-500 focus:border-blue-950 focus:outline-none">
        <input type="hidden" name="per_page" value="{{ $perPage }}">
        <button type="submit" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
            {{ __('Search') }}
        </button>
        @if ($search !== '')
            <a href="{{ route('customers.index', ['per_page' => $perPage]) }}" class="rounded-lg px-3 py-2 text-sm text-slate-500 hover:text-slate-900">{{ __('Clear') }}</a>
        @endif
    </form>

    <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 bg-blue-50/50 text-xs uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-4 py-3">{{ __('Customer') }}</th>
                    <th class="px-4 py-3">{{ __('Mobile') }}</th>
                    <th class="px-4 py-3">{{ __('Saved Measurements') }}</th>
                    <th class="px-4 py-3">{{ __('Orders') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('Action') }}</th>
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
                        <td class="px-4 py-3 text-slate-600">{{ $customer->orders_count }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                @can('customers.manage')
                                    <button type="button"
                                            data-edit-customer
                                            data-action="{{ route('customers.update', $customer) }}"
                                            data-name="{{ $customer->name }}"
                                            data-phone="{{ $customer->phone }}"
                                            data-alternate-phone="{{ $customer->alternate_phone }}"
                                            data-email="{{ $customer->email }}"
                                            data-address="{{ $customer->address }}"
                                            data-notes="{{ $customer->notes }}"
                                            class="rounded-lg border border-blue-200 bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-100">
                                        {{ __('Edit') }}
                                    </button>
                                @endcan
                                <a href="{{ route('customers.show', $customer) }}" class="rounded-lg border border-slate-300 px-3 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                    {{ __('Open Book') }}
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-500">
                            {{ __('No customers found.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.pagination', ['paginator' => $customers, 'label' => 'customers', 'perPage' => $perPage])

    @can('customers.manage')
        @php
            $modalMode = old('_modal');
            $openModal = in_array($modalMode, ['add-customer', 'edit-customer'], true) && $errors->any();
            $isEditRestore = $openModal && $modalMode === 'edit-customer';
        @endphp
        <div id="customer-modal"
             class="{{ $openModal ? 'flex' : 'hidden' }} fixed inset-0 z-50 items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]"
             role="dialog" aria-modal="true" aria-labelledby="customer-modal-title">
            <div class="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                    <div>
                        <h2 id="customer-modal-title" class="text-lg font-bold text-slate-900">
                            {{ $isEditRestore ? 'Edit Customer' : 'New Customer' }}
                        </h2>
                        <p id="customer-modal-subtitle" class="text-xs text-slate-500">
                            {{ $isEditRestore ? 'Update customer contact details and preferences.' : 'Create a customer profile to record measurements and orders.' }}
                        </p>
                    </div>
                    <button type="button" data-close-customer-modal
                            class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                            aria-label="Close modal">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <form id="customer-modal-form" method="POST"
                      action="{{ $isEditRestore ? old('_edit_action', route('customers.store')) : route('customers.store') }}"
                      class="space-y-4 p-6">
                    @if ($openModal)
                        <div id="customer-modal-errors" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700">
                            <ul class="list-disc space-y-1 pl-4">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <input type="hidden" name="_method" id="customer-modal-method" value="{{ $isEditRestore ? 'PUT' : 'POST' }}">
                    <input type="hidden" name="_modal" id="customer-modal-mode" value="{{ $isEditRestore ? 'edit-customer' : 'add-customer' }}">
                    <input type="hidden" name="_edit_action" id="customer-modal-edit-action" value="{{ old('_edit_action') }}">
                    @include('customers._form', ['submitLabel' => $isEditRestore ? 'Save Changes' : 'Create Customer'])
                    <button type="button" data-close-customer-modal
                            class="ml-2 rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Cancel
                    </button>
                </form>
            </div>
        </div>

        <script>
            (function () {
                const modal = document.getElementById('customer-modal');
                const form = document.getElementById('customer-modal-form');
                const openAddBtn = document.getElementById('open-add-customer-modal');
                if (!modal || !form) return;

                const titleEl = document.getElementById('customer-modal-title');
                const subtitleEl = document.getElementById('customer-modal-subtitle');
                const methodInput = document.getElementById('customer-modal-method');
                const modeInput = document.getElementById('customer-modal-mode');
                const editActionInput = document.getElementById('customer-modal-edit-action');
                const errorBox = document.getElementById('customer-modal-errors');
                const submitBtn = form.querySelector('button[type="submit"]');
                const storeAction = @json(route('customers.store'));

                const fields = {
                    name: form.querySelector('#name'),
                    phone: form.querySelector('#phone'),
                    alternate_phone: form.querySelector('#alternate_phone'),
                    email: form.querySelector('#email'),
                    address: form.querySelector('#address'),
                    notes: form.querySelector('#notes'),
                };

                function showModal() {
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                    if (fields.name) setTimeout(() => fields.name.focus(), 50);
                }

                function closeModal() {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }

                function clearErrors() {
                    if (errorBox) errorBox.classList.add('hidden');
                }

                function openAddModal() {
                    clearErrors();
                    form.action = storeAction;
                    methodInput.value = 'POST';
                    modeInput.value = 'add-customer';
                    editActionInput.value = '';
                    titleEl.textContent = 'New Customer';
                    subtitleEl.textContent = 'Create a customer profile to record measurements and orders.';
                    if (submitBtn) submitBtn.textContent = 'Create Customer';
                    Object.values(fields).forEach((el) => { if (el) el.value = ''; });
                    showModal();
                }

                function openEditModal(btn) {
                    clearErrors();
                    const action = btn.dataset.action;
                    form.action = action;
                    methodInput.value = 'PUT';
                    modeInput.value = 'edit-customer';
                    editActionInput.value = action;
                    titleEl.textContent = 'Edit ' + (btn.dataset.name || 'Customer');
                    subtitleEl.textContent = 'Update customer contact details and preferences.';
                    if (submitBtn) submitBtn.textContent = 'Save Changes';

                    fields.name.value = btn.dataset.name || '';
                    fields.phone.value = btn.dataset.phone || '';
                    fields.alternate_phone.value = btn.dataset.alternatePhone || '';
                    fields.email.value = btn.dataset.email || '';
                    fields.address.value = btn.dataset.address || '';
                    fields.notes.value = btn.dataset.notes || '';
                    showModal();
                }

                if (openAddBtn) openAddBtn.addEventListener('click', openAddModal);
                document.querySelectorAll('[data-edit-customer]').forEach((btn) => {
                    btn.addEventListener('click', () => openEditModal(btn));
                });
                modal.querySelectorAll('[data-close-customer-modal]').forEach((btn) => {
                    btn.addEventListener('click', closeModal);
                });
                modal.addEventListener('click', (e) => {
                    if (e.target === modal) closeModal();
                });
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                        closeModal();
                    }
                });
            })();
        </script>
    @endcan
@endsection
