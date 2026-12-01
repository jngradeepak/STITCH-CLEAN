@extends('layouts.app')

@section('title', 'Staff & Karigars')

@section('content')
    <div class="grid gap-8 lg:grid-cols-3">
        <div class="lg:col-span-2">
            <h1 class="text-2xl font-bold text-white">Staff &amp; Karigars</h1>
            <p class="mt-1 text-sm text-slate-400">Manage counter staff, master tailors, karigars, and delivery riders.</p>

            <div class="mt-6 overflow-hidden rounded-2xl border border-slate-800 bg-slate-900/70">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-800 bg-slate-950/60 text-xs uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-4 py-3">Member</th>
                            <th class="px-4 py-3">Role</th>
                            <th class="px-4 py-3">Branch</th>
                            <th class="px-4 py-3">Wage</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800">
                        @foreach ($memberships as $membership)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-white">{{ $membership->user?->name }}</div>
                                    <div class="text-xs text-slate-400">{{ $membership->user?->phone }} • {{ $membership->user?->email }}</div>
                                </td>
                                <td class="px-4 py-3 text-slate-300">{{ str_replace('_', ' ', ucfirst($membership->role_name)) }}</td>
                                <td class="px-4 py-3 text-slate-300">{{ $membership->branch?->name ?? 'All' }}</td>
                                <td class="px-4 py-3 text-slate-300">{{ str_replace('_', ' ', ucfirst($membership->wage_type)) }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $membership->status === 'active' ? 'bg-emerald-500/15 text-emerald-300' : 'bg-slate-800 text-slate-400' }}">
                                        {{ ucfirst($membership->status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @if ((int) $membership->user_id !== (int) auth()->id())
                                        <form method="POST" action="{{ route('tenant.staff.toggle-status', $membership) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg border border-slate-700 px-2.5 py-1 text-xs text-slate-300 hover:bg-slate-800">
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
        </div>

        <div class="rounded-2xl border border-slate-800 bg-slate-900/70 p-6">
            <h2 class="text-base font-semibold text-white">Add Staff / Karigar</h2>
            <form method="POST" action="{{ route('tenant.staff.store') }}" class="mt-4 space-y-3.5">
                @csrf
                <div>
                    <label for="name" class="block text-sm font-medium text-slate-300">Full Name</label>
                    <input id="name" name="name" type="text" required
                           class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                </div>
                <div>
                    <label for="phone" class="block text-sm font-medium text-slate-300">Mobile Number</label>
                    <input id="phone" name="phone" type="text" required
                           class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                </div>
                <div>
                    <label for="email" class="block text-sm font-medium text-slate-300">Email</label>
                    <input id="email" name="email" type="email" required
                           class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                </div>
                <div>
                    <label for="role_name" class="block text-sm font-medium text-slate-300">Role</label>
                    <select id="role_name" name="role_name"
                            class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}">{{ $role->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="branch_id" class="block text-sm font-medium text-slate-300">Branch</label>
                        <select id="branch_id" name="branch_id"
                                class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="wage_type" class="block text-sm font-medium text-slate-300">Wage Type</label>
                        <select id="wage_type" name="wage_type"
                                class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                            <option value="fixed">Fixed Salary</option>
                            <option value="piece_rate">Piece Rate (Karigar)</option>
                            <option value="mixed">Mixed</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium text-slate-300">Password</label>
                    <input id="password" name="password" type="password" required
                           class="mt-1 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                </div>
                <button type="submit" class="w-full rounded-lg bg-emerald-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-emerald-400">
                    Add Member
                </button>
            </form>
        </div>
    </div>
@endsection
