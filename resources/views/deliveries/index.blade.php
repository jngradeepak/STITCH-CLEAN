@extends('layouts.app')

@section('title', __('Deliveries & Order Desk'))

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ __('Deliveries & Order Desk') }}</h1>
            <p class="mt-1 text-sm text-slate-500">
                @if ($canManageAllOrders)
                    {{ __('Manage orders, assign staff or riders, track live updates, and collect delivery payments in one list.') }}
                @else
                    {{ __('View orders assigned to you, update status, and complete deliveries with payment collection.') }}
                @endif
            </p>
        </div>
    </div>

    {{-- Summary KPIs --}}
    <div class="mt-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/40 p-4 shadow-xs">
            <div class="text-xs font-medium uppercase tracking-wider text-emerald-800">{{ __('Ready for Delivery') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-emerald-700">{{ $readyCount }}</div>
            <div class="mt-0.5 text-xs text-emerald-700/80">{{ __('Waiting for pickup / handover') }}</div>
        </div>
        <div class="rounded-2xl border border-blue-200 bg-blue-50/40 p-4 shadow-xs">
            <div class="text-xs font-medium uppercase tracking-wider text-blue-800">{{ __('Assigned & Active') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-blue-700">{{ $assignedCount }}</div>
            <div class="mt-0.5 text-xs text-blue-700/80">{{ __('Orders assigned to staff / riders') }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="text-xs font-medium uppercase tracking-wider text-slate-500">{{ __('Delivered Today') }}</div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900">{{ $deliveredTodayCount }}</div>
            <div class="mt-0.5 text-xs text-slate-500">{{ __('Completed handovers today') }}</div>
        </div>
    </div>

    {{-- Search & Filters --}}
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <form method="GET" action="{{ route('deliveries.index') }}" class="flex flex-wrap items-center gap-2.5">
            <input type="text" name="q" value="{{ $search }}" placeholder="{{ __('Search order #, customer, phone...') }}"
                   class="min-w-[200px] flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
            <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                <option value="">{{ __('All Statuses') }}</option>
                @foreach ($statuses as $st)
                    <option value="{{ $st->value }}" @selected($statusFilter === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
            @if ($canManageAllOrders)
                <select name="assigned_to" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                    <option value="">{{ __('All Assignees') }}</option>
                    <option value="unassigned" @selected($assignedFilter === 'unassigned')>{{ __('Unassigned Only') }}</option>
                    <option value="me" @selected($assignedFilter === 'me')>{{ __('Assigned to Me') }}</option>
                    @foreach ($staffMembers as $member)
                        <option value="{{ $member->user_id }}" @selected((string) $assignedFilter === (string) $member->user_id)>
                            {{ $member->user?->name }} ({{ __(str_replace('_', ' ', ucfirst($member->role_name))) }})
                        </option>
                    @endforeach
                </select>
            @endif
            <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                {{ __('Filter') }}
            </button>
            @if ($search !== '' || $statusFilter !== '' || $assignedFilter !== '')
                <a href="{{ route('deliveries.index') }}" class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">
                    {{ __('Reset') }}
                </a>
            @endif
        </form>
    </div>

    {{-- Unified Order List --}}
    <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-blue-50/50 px-5 py-3.5">
            <div>
                <h2 class="text-base font-semibold text-slate-900">{{ __('Order List') }}</h2>
                <p class="text-xs text-slate-500">{{ __('Use the three-dot menu (⋮) on any row to assign, update status, or collect & deliver.') }}</p>
            </div>
            <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-slate-700 ring-1 ring-slate-200">
                {{ $orders->total() }} {{ __('order(s)') }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50/70 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">{{ __('Order & Customer') }}</th>
                        <th class="px-4 py-3">{{ __('Assigned To') }}</th>
                        <th class="px-4 py-3">{{ __('Status & Latest Update') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('Balance Due') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($orders as $order)
                        @php
                            $statusEnum = $order->statusEnum();
                            $latestLog = $order->statusLogs->first();
                            $isDelivered = $order->status === \App\Modules\OrdersPOS\Enums\OrderStatus::DELIVERED->value;
                            $isCancelled = $order->status === \App\Modules\OrdersPOS\Enums\OrderStatus::CANCELLED->value;
                            $canCollectPayment = auth()->user()?->can('payments.collect') || (int) $order->assigned_to === (int) auth()->id();
                        @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-4 py-4 align-top">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if (auth()->user()?->can('orders.view'))
                                        <a href="{{ route('orders.show', $order) }}" class="font-mono text-sm font-bold text-blue-600 hover:underline">
                                            {{ $order->order_number }}
                                        </a>
                                    @else
                                        <span class="font-mono text-sm font-bold text-slate-900">{{ $order->order_number }}</span>
                                    @endif
                                    @if ($order->rack_location)
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-700">
                                            Rack: {{ $order->rack_location }}
                                        </span>
                                    @endif
                                    @if ($order->is_urgent)
                                        <span class="rounded bg-rose-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase text-rose-700">Urgent</span>
                                    @endif
                                </div>
                                <div class="mt-1 font-medium text-slate-900">
                                    {{ $order->customer?->name ?? 'Customer' }}
                                    @if ($order->customer?->phone)
                                        <span class="ml-1 font-mono text-xs text-slate-500">• {{ $order->customer->phone }}</span>
                                    @endif
                                </div>
                                @if ($order->customer?->address)
                                    <div class="mt-0.5 text-xs text-slate-500">{{ $order->customer->address }}</div>
                                @endif
                                <div class="mt-1 text-xs text-slate-500">
                                    {{ $order->items->count() }} item(s) • Due: {{ $order->delivery_date?->format('d M Y') ?? '-' }}
                                </div>
                            </td>

                            <td class="px-4 py-4 align-top">
                                @if ($order->assignedTo)
                                    <div class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">
                                        {{ $order->assignedTo->name }}
                                    </div>
                                    <div class="mt-1 text-[11px] text-slate-400">
                                        {{ $order->assigned_at ? 'Assigned ' . $order->assigned_at->format('d M, h:i A') : 'Assigned' }}
                                    </div>
                                @else
                                    <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-500">
                                        {{ __('Unassigned') }}
                                    </span>
                                @endif
                            </td>

                            <td class="px-4 py-4 align-top">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $statusEnum->badgeClasses() }}">
                                    {{ $statusEnum->label() }}
                                </span>
                                @if ($latestLog)
                                    <div class="mt-1.5 text-xs text-slate-600">
                                        {{ $latestLog->notes ?: str_replace('_', ' ', ucfirst($latestLog->to_status)) }}
                                    </div>
                                    <div class="mt-0.5 text-[11px] text-slate-400">
                                        {{ $latestLog->changedBy?->name ? 'by ' . $latestLog->changedBy->name . ' • ' : '' }}{{ $latestLog->created_at?->format('d M, h:i A') }}
                                    </div>
                                @endif
                            </td>

                            <td class="px-4 py-4 align-top text-right whitespace-nowrap">
                                <div class="font-mono text-sm font-bold {{ (float) $order->balance_amount > 0 ? 'text-amber-700' : 'text-emerald-700' }}">
                                    {{ $company->currency }} {{ number_format((float) $order->balance_amount, 2) }}
                                </div>
                                <div class="mt-0.5 font-mono text-[11px] text-slate-400">
                                    Total: {{ number_format((float) $order->total_amount, 2) }}
                                </div>
                            </td>

                            <td class="px-4 py-4 align-top text-right whitespace-nowrap">
                                <div class="relative inline-block text-left" data-action-menu-wrapper>
                                    <button type="button"
                                            data-action-menu-toggle
                                            aria-haspopup="true"
                                            aria-expanded="false"
                                            aria-label="Actions for {{ $order->order_number }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:border-blue-300 hover:bg-blue-50 hover:text-blue-700">
                                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                            <path d="M10 6a1.5 1.5 0 110-3 1.5 1.5 0 010 3zm0 5.5a1.5 1.5 0 110-3 1.5 1.5 0 010 3zm0 5.5a1.5 1.5 0 110-3 1.5 1.5 0 010 3z"/>
                                        </svg>
                                    </button>

                                    <div data-action-menu
                                         class="hidden fixed z-50 w-56 rounded-xl border border-slate-200 bg-white py-1.5 text-left shadow-xl">
                                        @if ($canManageAllOrders || auth()->user()?->can('delivery.manage'))
                                            <button type="button"
                                                    data-open-assign-modal
                                                    data-action="{{ route('deliveries.assign', $order) }}"
                                                    data-order-number="{{ $order->order_number }}"
                                                    data-assigned-to="{{ $order->assigned_to ?? '' }}"
                                                    class="flex w-full items-center gap-2 px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-blue-50 hover:text-blue-700">
                                                <span>{{ __('Assign / Reassign Staff') }}</span>
                                            </button>
                                        @endif

                                        <button type="button"
                                                data-open-status-modal
                                                data-action="{{ route('deliveries.status.update', $order) }}"
                                                data-order-number="{{ $order->order_number }}"
                                                data-status="{{ $order->status }}"
                                                data-rack="{{ $order->rack_location ?? '' }}"
                                                class="flex w-full items-center gap-2 px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-blue-50 hover:text-blue-700">
                                            <span>{{ __('Update Status & Rack') }}</span>
                                        </button>

                                        @if (! $isDelivered && ! $isCancelled)
                                            <button type="button"
                                                    data-open-complete-modal
                                                    data-action="{{ route('deliveries.complete', $order) }}"
                                                    data-order-number="{{ $order->order_number }}"
                                                    data-balance="{{ number_format((float) $order->balance_amount, 2, '.', '') }}"
                                                    data-can-collect="{{ $canCollectPayment ? '1' : '0' }}"
                                                    class="flex w-full items-center gap-2 px-3.5 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">
                                                <span>{{ __('Collect & Mark Delivered') }}</span>
                                            </button>
                                        @endif

                                        @if (auth()->user()?->can('orders.view'))
                                            <div class="my-1 border-t border-slate-100"></div>
                                            <a href="{{ route('orders.show', $order) }}"
                                               class="block px-3.5 py-2 text-xs font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900">
                                                {{ __('View Order Details') }}
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-sm text-slate-500">
                                No orders found for your filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @include('partials.pagination', ['paginator' => $orders, 'label' => 'orders', 'perPage' => $perPage])

    {{-- Modal 1: Assign / Reassign Order --}}
    <div id="assign-order-modal"
         class="hidden fixed inset-0 z-50 items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]"
         role="dialog" aria-modal="true" aria-labelledby="assign-modal-title">
        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <div>
                    <h2 id="assign-modal-title" class="text-base font-bold text-slate-900">Assign Order</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Assigned staff will see this order in their list and can update its status.</p>
                </div>
                <button type="button" data-close-modal="assign-order-modal" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700">&times;</button>
            </div>
            <form id="assign-order-form" method="POST" action="" class="space-y-4 p-5">
                @csrf
                <div>
                    <label for="assign_user_select" class="block text-sm font-medium text-slate-700">Assign To</label>
                    <select id="assign_user_select" name="assigned_to"
                            class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                        <option value="">Unassigned</option>
                        @foreach ($staffMembers as $member)
                            <option value="{{ $member->user_id }}">
                                {{ $member->user?->name }} ({{ str_replace('_', ' ', ucfirst($member->role_name)) }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="assign_notes" class="block text-sm font-medium text-slate-700">Note (Optional)</label>
                    <input id="assign_notes" name="notes" type="text" placeholder="e.g. Deliver before 6 PM"
                           class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 pt-3">
                    <button type="button" data-close-modal="assign-order-modal" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ __('Cancel') }}</button>
                    <button type="submit" class="rounded-lg bg-blue-950 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-900">{{ __('Save Assignment') }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal 2: Update Status & Rack --}}
    <div id="status-order-modal"
         class="hidden fixed inset-0 z-50 items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]"
         role="dialog" aria-modal="true" aria-labelledby="status-modal-title">
        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <div>
                    <h2 id="status-modal-title" class="text-base font-bold text-slate-900">Update Order Status</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Status update reflects immediately in the main order list.</p>
                </div>
                <button type="button" data-close-modal="status-order-modal" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700">&times;</button>
            </div>
            <form id="status-order-form" method="POST" action="" class="space-y-4 p-5">
                @csrf
                @method('PATCH')
                <div>
                    <label for="status_select" class="block text-sm font-medium text-slate-700">New Status</label>
                    <select id="status_select" name="status" required
                            class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                        @foreach ($statuses as $st)
                            <option value="{{ $st->value }}">{{ $st->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status_rack" class="block text-sm font-medium text-slate-700">Rack Location (Optional)</label>
                    <input id="status_rack" name="rack_location" type="text" placeholder="e.g. R-5"
                           class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900">
                </div>
                <div>
                    <label for="status_notes" class="block text-sm font-medium text-slate-700">Action Note (Optional)</label>
                    <input id="status_notes" name="notes" type="text" placeholder="e.g. Out for delivery / Customer requested evening"
                           class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 pt-3">
                    <button type="button" data-close-modal="status-order-modal" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ __('Cancel') }}</button>
                    <button type="submit" class="rounded-lg bg-blue-950 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-900">{{ __('Update Status') }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal 3: Collect Payment & Mark Delivered --}}
    <div id="complete-delivery-modal"
         class="hidden fixed inset-0 z-50 items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]"
         role="dialog" aria-modal="true" aria-labelledby="complete-modal-title">
        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                <div>
                    <h2 id="complete-modal-title" class="text-base font-bold text-slate-900">Complete Delivery</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Collect remaining balance (if any) and mark order delivered.</p>
                </div>
                <button type="button" data-close-modal="complete-delivery-modal" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700">&times;</button>
            </div>
            <form id="complete-delivery-form" method="POST" action="" class="space-y-4 p-5">
                @csrf
                <div id="complete_payment_fields" class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="complete_collect_amount" class="block text-sm font-medium text-slate-700">Collect ({{ $company->currency }})</label>
                        <input id="complete_collect_amount" name="collect_amount" type="number" step="0.01" min="0"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-mono text-sm text-slate-900">
                    </div>
                    <div>
                        <label for="complete_payment_mode" class="block text-sm font-medium text-slate-700">Mode</label>
                        <select id="complete_payment_mode" name="payment_mode"
                                class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                            <option value="cash">Cash</option>
                            <option value="upi">UPI / QR</option>
                            <option value="card">Card</option>
                            <option value="bank">Bank</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label for="complete_notes" class="block text-sm font-medium text-slate-700">Delivery Note</label>
                    <input id="complete_notes" name="notes" type="text" placeholder="Handed over to customer"
                           class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 pt-3">
                    <button type="button" data-close-modal="complete-delivery-modal" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ __('Cancel') }}</button>
                    <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">{{ __('Mark Delivered') }}</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            let activeMenu = null;

            function closeAllMenus() {
                document.querySelectorAll('[data-action-menu]').forEach((menu) => {
                    menu.classList.add('hidden');
                });
                document.querySelectorAll('[data-action-menu-toggle]').forEach((btn) => {
                    btn.setAttribute('aria-expanded', 'false');
                });
                activeMenu = null;
            }

            document.querySelectorAll('[data-action-menu-toggle]').forEach((btn) => {
                btn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const wrapper = btn.closest('[data-action-menu-wrapper]');
                    const menu = wrapper ? wrapper.querySelector('[data-action-menu]') : null;
                    if (!menu) return;

                    const wasOpen = !menu.classList.contains('hidden');
                    closeAllMenus();

                    if (!wasOpen) {
                        menu.classList.remove('hidden');
                        const rect = btn.getBoundingClientRect();
                        const menuHeight = menu.offsetHeight || 170;
                        const menuWidth = menu.offsetWidth || 224;
                        const spaceBelow = window.innerHeight - rect.bottom;
                        const top = spaceBelow < menuHeight + 12
                            ? Math.max(8, rect.top - menuHeight - 6)
                            : rect.bottom + 6;
                        const left = Math.max(8, Math.min(window.innerWidth - menuWidth - 8, rect.right - menuWidth));
                        menu.style.top = `${top}px`;
                        menu.style.left = `${left}px`;
                        btn.setAttribute('aria-expanded', 'true');
                        activeMenu = menu;
                    }
                });
            });

            document.addEventListener('click', (e) => {
                if (activeMenu && !activeMenu.contains(e.target)) {
                    closeAllMenus();
                }
            });

            window.addEventListener('scroll', closeAllMenus, true);
            window.addEventListener('resize', closeAllMenus);

            function openModal(id) {
                closeAllMenus();
                const el = document.getElementById(id);
                if (!el) return;
                el.classList.remove('hidden');
                el.classList.add('flex');
            }

            function closeModal(id) {
                const el = document.getElementById(id);
                if (!el) return;
                el.classList.add('hidden');
                el.classList.remove('flex');
            }

            document.querySelectorAll('[data-close-modal]').forEach((btn) => {
                btn.addEventListener('click', () => closeModal(btn.dataset.closeModal));
            });

            ['assign-order-modal', 'status-order-modal', 'complete-delivery-modal'].forEach((id) => {
                const modal = document.getElementById(id);
                if (!modal) return;
                modal.addEventListener('click', (e) => {
                    if (e.target === modal) closeModal(id);
                });
            });

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closeAllMenus();
                    ['assign-order-modal', 'status-order-modal', 'complete-delivery-modal'].forEach(closeModal);
                }
            });

            document.querySelectorAll('[data-open-assign-modal]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const form = document.getElementById('assign-order-form');
                    const title = document.getElementById('assign-modal-title');
                    const select = document.getElementById('assign_user_select');
                    const notes = document.getElementById('assign_notes');
                    form.action = btn.dataset.action || '';
                    title.textContent = 'Assign ' + (btn.dataset.orderNumber || 'Order');
                    select.value = btn.dataset.assignedTo || '';
                    notes.value = '';
                    openModal('assign-order-modal');
                });
            });

            document.querySelectorAll('[data-open-status-modal]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const form = document.getElementById('status-order-form');
                    const title = document.getElementById('status-modal-title');
                    const select = document.getElementById('status_select');
                    const rack = document.getElementById('status_rack');
                    const notes = document.getElementById('status_notes');
                    form.action = btn.dataset.action || '';
                    title.textContent = 'Update Status — ' + (btn.dataset.orderNumber || 'Order');
                    select.value = btn.dataset.status || 'booked';
                    rack.value = btn.dataset.rack || '';
                    notes.value = '';
                    openModal('status-order-modal');
                });
            });

            document.querySelectorAll('[data-open-complete-modal]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const form = document.getElementById('complete-delivery-form');
                    const title = document.getElementById('complete-modal-title');
                    const payFields = document.getElementById('complete_payment_fields');
                    const amountInput = document.getElementById('complete_collect_amount');
                    const notes = document.getElementById('complete_notes');
                    const balance = parseFloat(btn.dataset.balance || '0');
                    const canCollect = btn.dataset.canCollect === '1';

                    form.action = btn.dataset.action || '';
                    title.textContent = 'Deliver ' + (btn.dataset.orderNumber || 'Order');
                    notes.value = '';

                    if (balance > 0 && canCollect) {
                        payFields.classList.remove('hidden');
                        amountInput.value = balance.toFixed(2);
                        amountInput.max = balance.toFixed(2);
                    } else {
                        payFields.classList.add('hidden');
                        amountInput.value = '0';
                    }

                    openModal('complete-delivery-modal');
                });
            });
        })();
    </script>
@endsection
