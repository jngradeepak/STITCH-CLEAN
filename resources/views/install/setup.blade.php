@extends('layouts.guest')

@section('title', 'Installer Step 3 — Migrate & Admin')

@section('content')
    <div class="mb-4 flex items-center justify-between text-xs font-semibold uppercase tracking-wider text-blue-700">
        <span>Step 3 of 3</span>
        <span>Migrate &amp; Super Admin</span>
    </div>

    <h1 class="text-xl font-bold text-slate-900">Create Super Admin Account</h1>
    <p class="mt-1 text-sm text-slate-500">This runs database migrations, seeds SaaS plans, and locks the installer.</p>

    @if (session('status'))
        <div class="mt-4 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs text-blue-800">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('install.finish') }}" class="mt-5 space-y-3.5">
        @csrf
        <div>
            <label for="admin_name" class="block text-xs font-medium text-slate-600">Super Admin Name</label>
            <input id="admin_name" name="admin_name" type="text" value="{{ old('admin_name', 'Platform Admin') }}" required
                   class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="admin_email" class="block text-xs font-medium text-slate-600">Email</label>
                <input id="admin_email" name="admin_email" type="email" value="{{ old('admin_email') }}" required
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
            </div>
            <div>
                <label for="admin_phone" class="block text-xs font-medium text-slate-600">Mobile Number</label>
                <input id="admin_phone" name="admin_phone" type="text" value="{{ old('admin_phone') }}" required
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="admin_password" class="block text-xs font-medium text-slate-600">Password</label>
                <input id="admin_password" name="admin_password" type="password" required
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
            </div>
            <div>
                <label for="admin_password_confirmation" class="block text-xs font-medium text-slate-600">Confirm Password</label>
                <input id="admin_password_confirmation" name="admin_password_confirmation" type="password" required
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
            </div>
        </div>

        <label class="flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs text-slate-700">
            <input type="checkbox" name="load_demo_data" value="1" class="rounded border-slate-300 text-blue-600">
            Load sample demo shop, customers, measurements &amp; orders
        </label>

        <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-blue-700">
            Run Migrations &amp; Finish Install
        </button>
    </form>
@endsection
