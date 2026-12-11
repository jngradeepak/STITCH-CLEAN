@extends('layouts.app')

@section('title', __('Staff & Tailors'))

@section('content')
    <div class="grid gap-8 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <h1 class="text-2xl font-bold text-slate-900">{{ __('Staff & Tailors') }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ __('Manage counter staff, master tailors, workshop workers, and delivery riders.') }}</p>

            <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-blue-50/50 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">{{ __('Member') }}</th>
                            <th class="px-4 py-3">{{ __('Role') }}</th>
                            <th class="px-4 py-3">{{ __('Branch') }}</th>
                            <th class="px-4 py-3">{{ __('Wage') }}</th>
                            <th class="px-4 py-3">{{ __('Status') }}</th>
                            <th class="px-4 py-3 text-right">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($memberships as $membership)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900">{{ $membership->user?->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $membership->user?->phone }} • {{ $membership->user?->email }}</div>
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ \App\Modules\AuthTenant\Enums\UserRole::tryFrom($membership->role_name)?->label() ?? str_replace('_', ' ', ucfirst($membership->role_name)) }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $membership->branch?->name ?? 'All' }}</td>
                                <td class="px-4 py-3 text-slate-600">
                                    <div class="font-medium text-slate-800">{{ $membership->wageLabel() }}</div>
                                    @if ($membership->isMonthly() && (float) $membership->monthly_salary > 0)
                                        <div class="text-xs font-mono text-slate-500">{{ $currency }} {{ number_format((float) $membership->monthly_salary, 2) }}/mo</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $membership->status === 'active' ? 'bg-blue-50 text-blue-700' : 'bg-slate-100 text-slate-500' }}">
                                        {{ ucfirst($membership->status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                                data-edit-staff
                                                data-action="{{ route('tenant.staff.update', $membership) }}"
                                                data-name="{{ $membership->user?->name }}"
                                                data-phone="{{ $membership->user?->phone }}"
                                                data-email="{{ $membership->user?->email }}"
                                                data-role-name="{{ $membership->role_name }}"
                                                data-branch-id="{{ $membership->branch_id ?? '' }}"
                                                data-wage-type="{{ $membership->wage_type === 'piece_rate' ? 'piece_rate' : 'monthly' }}"
                                                data-monthly-salary="{{ (float) $membership->monthly_salary > 0 ? number_format((float) $membership->monthly_salary, 2, '.', '') : '' }}"
                                                class="rounded-lg border border-blue-200 bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-100">
                                            Edit
                                        </button>
                                        @if ((int) $membership->user_id !== (int) auth()->id())
                                            <form method="POST" action="{{ route('tenant.staff.toggle-status', $membership) }}" class="inline-block">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                                    {{ $membership->status === 'active' ? 'Deactivate' : 'Activate' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $memberships, 'label' => 'staff members', 'perPage' => $perPage])
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-6">
            @php
                $isCreateErrorRestore = old('_modal') !== 'edit-staff';
            @endphp
            <h2 class="text-base font-semibold text-slate-900">{{ __('Add Staff / Tailor') }}</h2>
            <p class="mt-1 text-xs text-slate-500">{{ __('Create a team account and assign their role, branch, and wage mode.') }}</p>
            <form method="POST" action="{{ route('tenant.staff.store') }}" autocomplete="off" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="name" class="block text-sm font-medium text-slate-600">Full Name</label>
                    <input id="name" name="name" type="text" required
                           value="{{ $isCreateErrorRestore ? old('name') : '' }}"
                           class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                </div>
                <div>
                    <label for="phone" class="block text-sm font-medium text-slate-600">Mobile Number</label>
                    <input id="phone" name="phone" type="text" required
                           value="{{ $isCreateErrorRestore ? old('phone') : '' }}"
                           class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                </div>
                <div>
                    <label for="email" class="block text-sm font-medium text-slate-600">Email</label>
                    <input id="email" name="email" type="email" required autocomplete="off"
                           value="{{ $isCreateErrorRestore ? old('email') : '' }}"
                           class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                </div>
                <div>
                    <label for="role_name" class="block text-sm font-medium text-slate-600">Role</label>
                    <select id="role_name" name="role_name"
                            class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" @selected($isCreateErrorRestore && old('role_name') === $role->value)>{{ $role->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="branch_id" class="block text-sm font-medium text-slate-600">Branch</label>
                        <select id="branch_id" name="branch_id"
                                class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected($isCreateErrorRestore && (string) old('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="wage_type" class="block text-sm font-medium text-slate-600">Wage Type</label>
                        <select id="wage_type" name="wage_type"
                                class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                            <option value="monthly" @selected(! $isCreateErrorRestore || old('wage_type', 'monthly') === 'monthly')>Monthly</option>
                            <option value="piece_rate" @selected($isCreateErrorRestore && old('wage_type') === 'piece_rate')>Per Piece</option>
                        </select>
                    </div>
                </div>
                <div id="monthly_salary_wrap">
                    <label for="monthly_salary" class="block text-sm font-medium text-slate-600">Monthly Salary ({{ $currency }})</label>
                    <input id="monthly_salary" name="monthly_salary" type="number" step="0.01" min="0"
                           placeholder="e.g. 15000"
                           value="{{ $isCreateErrorRestore ? old('monthly_salary') : '' }}"
                           class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 font-mono text-sm text-slate-900 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                    <p class="mt-1 text-xs text-slate-500">Fixed monthly pay; you can credit and pay it from Worker Wages.</p>
                </div>
                <p id="piece_rate_hint" class="hidden rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-600">
                    Per-piece wage is calculated automatically from each service's default worker rate (or custom workshop assignment).
                </p>
                <div>
                    <label for="password" class="block text-sm font-medium text-slate-600">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="new-password"
                           class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                </div>
                <button type="submit" class="w-full rounded-lg bg-blue-950 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-blue-900">
                    Add Member
                </button>
            </form>
        </div>
    </div>

    @php
        $openEditModal = old('_modal') === 'edit-staff' && $errors->any();
    @endphp
    <div id="staff-edit-modal"
         class="{{ $openEditModal ? 'flex' : 'hidden' }} fixed inset-0 z-50 items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]"
         role="dialog" aria-modal="true" aria-labelledby="staff-edit-modal-title">
        <div class="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                <div>
                    <h2 id="staff-edit-modal-title" class="text-lg font-bold text-slate-900">Edit Staff / Tailor</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Update member details, role, branch, wage type, or password.</p>
                </div>
                <button type="button" data-close-staff-modal
                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                        aria-label="Close modal">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form id="staff-edit-form" method="POST" action="{{ $openEditModal ? old('_edit_action') : '' }}" autocomplete="off" class="space-y-4 p-6">
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal" value="edit-staff">
                <input type="hidden" name="_edit_action" id="staff-edit-action" value="{{ old('_edit_action') }}">

                @if ($openEditModal)
                    <div id="staff-edit-errors" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700">
                        <ul class="list-disc space-y-1 pl-4">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div>
                    <label for="edit_staff_name" class="block text-sm font-medium text-slate-600">Full Name</label>
                    <input id="edit_staff_name" name="name" type="text" required
                           value="{{ $openEditModal ? old('name') : '' }}"
                           class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="edit_staff_phone" class="block text-sm font-medium text-slate-600">Mobile Number</label>
                        <input id="edit_staff_phone" name="phone" type="text" required
                               value="{{ $openEditModal ? old('phone') : '' }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                    </div>
                    <div>
                        <label for="edit_staff_email" class="block text-sm font-medium text-slate-600">Email</label>
                        <input id="edit_staff_email" name="email" type="email" required autocomplete="off"
                               value="{{ $openEditModal ? old('email') : '' }}"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="edit_staff_role" class="block text-sm font-medium text-slate-600">Role</label>
                        <select id="edit_staff_role" name="role_name"
                                class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                            @foreach ($roles as $role)
                                <option value="{{ $role->value }}" @selected($openEditModal && old('role_name') === $role->value)>{{ $role->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="edit_staff_wage" class="block text-sm font-medium text-slate-600">Wage Type</label>
                        <select id="edit_staff_wage" name="wage_type"
                                class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                            <option value="monthly" @selected($openEditModal && old('wage_type') === 'monthly')>Monthly</option>
                            <option value="piece_rate" @selected($openEditModal && old('wage_type') === 'piece_rate')>Per Piece</option>
                        </select>
                    </div>
                </div>

                <div id="edit_staff_monthly_salary_wrap">
                    <label for="edit_staff_monthly_salary" class="block text-sm font-medium text-slate-600">Monthly Salary ({{ $currency }})</label>
                    <input id="edit_staff_monthly_salary" name="monthly_salary" type="number" step="0.01" min="0"
                           placeholder="e.g. 15000"
                           value="{{ $openEditModal ? old('monthly_salary') : '' }}"
                           class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 font-mono text-sm text-slate-900 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="edit_staff_branch" class="block text-sm font-medium text-slate-600">Branch</label>
                        <select id="edit_staff_branch" name="branch_id"
                                class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                            <option value="" @selected($openEditModal && (string) old('branch_id') === '')>All Branches</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected($openEditModal && (string) old('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="edit_staff_password" class="block text-sm font-medium text-slate-600">New Password (Optional)</label>
                        <input id="edit_staff_password" name="password" type="password" autocomplete="new-password"
                               placeholder="Leave blank to keep current"
                               class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-blue-950 focus:ring-1 focus:ring-blue-600 focus:outline-none">
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-slate-200 pt-4">
                    <button type="button" data-close-staff-modal
                            class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                        Cancel
                    </button>
                    <button type="submit"
                            class="rounded-lg bg-blue-950 px-5 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-900">
                        Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const createRoleSelect = document.getElementById('role_name');
            const createWageSelect = document.getElementById('wage_type');
            const createSalaryWrap = document.getElementById('monthly_salary_wrap');
            const createSalaryInput = document.getElementById('monthly_salary');
            const pieceRateHint = document.getElementById('piece_rate_hint');
            let userChangedCreateWage = false;

            function syncCreateWageVisibility() {
                if (!createWageSelect || !createSalaryWrap || !createSalaryInput) return;
                const isMonthly = createWageSelect.value === 'monthly';
                createSalaryWrap.classList.toggle('hidden', !isMonthly);
                if (pieceRateHint) {
                    pieceRateHint.classList.toggle('hidden', isMonthly);
                }
                if (!isMonthly) {
                    createSalaryInput.value = '';
                }
            }

            if (createWageSelect) {
                createWageSelect.addEventListener('change', () => {
                    userChangedCreateWage = true;
                    syncCreateWageVisibility();
                });
                syncCreateWageVisibility();
            }

            if (createRoleSelect && createWageSelect) {
                createRoleSelect.addEventListener('change', () => {
                    if (!userChangedCreateWage) {
                        createWageSelect.value = createRoleSelect.value === 'master_karigar' ? 'piece_rate' : 'monthly';
                        syncCreateWageVisibility();
                    }
                });
            }

            const modal = document.getElementById('staff-edit-modal');
            const form = document.getElementById('staff-edit-form');
            if (!modal || !form) return;

            const titleEl = document.getElementById('staff-edit-modal-title');
            const actionInput = document.getElementById('staff-edit-action');
            const errorBox = document.getElementById('staff-edit-errors');
            const editSalaryWrap = document.getElementById('edit_staff_monthly_salary_wrap');

            const fields = {
                name: document.getElementById('edit_staff_name'),
                phone: document.getElementById('edit_staff_phone'),
                email: document.getElementById('edit_staff_email'),
                role_name: document.getElementById('edit_staff_role'),
                branch_id: document.getElementById('edit_staff_branch'),
                wage_type: document.getElementById('edit_staff_wage'),
                monthly_salary: document.getElementById('edit_staff_monthly_salary'),
                password: document.getElementById('edit_staff_password'),
            };

            function syncEditWageVisibility() {
                if (!fields.wage_type || !editSalaryWrap || !fields.monthly_salary) return;
                const isMonthly = fields.wage_type.value === 'monthly';
                editSalaryWrap.classList.toggle('hidden', !isMonthly);
                if (!isMonthly) {
                    fields.monthly_salary.value = '';
                }
            }

            if (fields.wage_type) {
                fields.wage_type.addEventListener('change', syncEditWageVisibility);
                syncEditWageVisibility();
            }

            function openEditModal(btn) {
                if (errorBox) errorBox.classList.add('hidden');

                const action = btn.dataset.action || '';
                form.action = action;
                actionInput.value = action;
                titleEl.textContent = 'Edit ' + (btn.dataset.name || 'Staff Member');

                fields.name.value = btn.dataset.name || '';
                fields.phone.value = btn.dataset.phone || '';
                fields.email.value = btn.dataset.email || '';
                fields.role_name.value = btn.dataset.roleName || '';
                fields.branch_id.value = btn.dataset.branchId || '';
                fields.wage_type.value = btn.dataset.wageType || 'monthly';
                fields.monthly_salary.value = btn.dataset.monthlySalary || '';
                fields.password.value = '';
                syncEditWageVisibility();

                modal.classList.remove('hidden');
                modal.classList.add('flex');
                setTimeout(() => fields.name.focus(), 50);
            }

            function closeModal() {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }

            document.querySelectorAll('[data-edit-staff]').forEach((btn) => {
                btn.addEventListener('click', () => openEditModal(btn));
            });
            modal.querySelectorAll('[data-close-staff-modal]').forEach((btn) => {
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
@endsection
