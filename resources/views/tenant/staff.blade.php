@extends('layouts.app')

@section('title', 'Staff & Karigars')

@section('content')
    <div class="grid gap-8 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <h1 class="text-2xl font-bold text-slate-900">Staff &amp; Karigars</h1>
            <p class="mt-1 text-sm text-slate-500">Manage counter staff, master tailors, karigars, and delivery riders.</p>

            <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-blue-50/50 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Member</th>
                            <th class="px-4 py-3">Role</th>
                            <th class="px-4 py-3">Branch</th>
                            <th class="px-4 py-3">Wage</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($memberships as $membership)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900">{{ $membership->user?->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $membership->user?->phone }} • {{ $membership->user?->email }}</div>
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ str_replace('_', ' ', ucfirst($membership->role_name)) }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $membership->branch?->name ?? 'All' }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ str_replace('_', ' ', ucfirst($membership->wage_type)) }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $membership->status === 'active' ? 'bg-blue-50 text-blue-700' : 'bg-slate-100 text-slate-500' }}">
                                        {{ ucfirst($membership->status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @if ((int) $membership->user_id !== (int) auth()->id())
                                        <form method="POST" action="{{ route('tenant.staff.toggle-status', $membership) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs text-slate-600 hover:bg-slate-100">
                                                {{ $membership->status === 'active' ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $memberships, 'label' => 'staff members', 'perPage' => $perPage])
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white shadow-xs p-6">
            <h2 class="text-base font-semibold text-slate-900">Add Staff / Karigar</h2>
            <form method="POST" action="{{ route('tenant.staff.store') }}" class="mt-4 space-y-3.5">
                @csrf
                <div>
                    <label for="name" class="block text-sm font-medium text-slate-600">Full Name</label>
                    <input id="name" name="name" type="text" required
                           class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                </div>
                <div>
                    <label for="phone" class="block text-sm font-medium text-slate-600">Mobile Number</label>
                    <input id="phone" name="phone" type="text" required
                           class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                </div>
                <div>
                    <label for="email" class="block text-sm font-medium text-slate-600">Email</label>
                    <input id="email" name="email" type="email" required
                           class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                </div>
                <div>
                    <label for="role_name" class="block text-sm font-medium text-slate-600">Role</label>
                    <select id="role_name" name="role_name"
                            class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}">{{ $role->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="branch_id" class="block text-sm font-medium text-slate-600">Branch</label>
                        <select id="branch_id" name="branch_id"
                                class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="wage_type" class="block text-sm font-medium text-slate-600">Wage Type</label>
                        <select id="wage_type" name="wage_type"
                                class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                            <option value="fixed">Fixed Salary</option>
                            <option value="piece_rate">Piece Rate (Karigar)</option>
                            <option value="mixed">Mixed</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium text-slate-600">Password</label>
                    <input id="password" name="password" type="password" required
                           class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                </div>
                <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-blue-700">
                    Add Member
                </button>
            </form>
        </div>
    </div>
@endsection
