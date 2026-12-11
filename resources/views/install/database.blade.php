@extends('layouts.guest')

@section('title', 'Installer Step 2 — Database & App')

@section('content')
    <div class="mb-4 flex items-center justify-between text-xs font-semibold uppercase tracking-wider text-blue-700">
        <span>Step 2 of 3</span>
        <span>Database &amp; Environment</span>
    </div>

    <h1 class="text-xl font-bold text-slate-900">Configure Application &amp; Database</h1>
    <p class="mt-1 text-sm text-slate-500">Credentials are tested live before writing <code class="font-mono">.env</code>.</p>

    @if ($errors->any())
        <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('install.database.save') }}" class="mt-5 space-y-3.5">
        @csrf
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="app_name" class="block text-xs font-medium text-slate-600">Application Name</label>
                <input id="app_name" name="app_name" type="text" value="{{ old('app_name', $appName) }}" required
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
            </div>
            <div>
                <label for="deployment_mode" class="block text-xs font-medium text-slate-600">Edition Mode</label>
                <select id="deployment_mode" name="deployment_mode" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
                    <option value="saas" @selected(old('deployment_mode') === 'saas')>Multi-Tenant SaaS</option>
                    <option value="self_hosted" @selected(old('deployment_mode') === 'self_hosted')>Self-Hosted Standalone</option>
                </select>
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="app_url" class="block text-xs font-medium text-slate-600">Application URL</label>
                <input id="app_url" name="app_url" type="url" value="{{ old('app_url', $appUrl) }}" required
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
            </div>
            <div>
                <label for="saas_currency" class="block text-xs font-medium text-slate-600">SaaS Pricing Currency</label>
                <select id="saas_currency" name="saas_currency" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
                    @foreach ($currencies as $code => $label)
                        <option value="{{ $code }}" @selected(old('saas_currency', $saasCurrency) === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label for="db_connection" class="block text-xs font-medium text-slate-600">Database Driver</label>
            <select id="db_connection" name="db_connection" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
                <option value="mysql" @selected(old('db_connection', $dbConnection) === 'mysql')>MySQL 8+ / MariaDB</option>
                <option value="sqlite" @selected(old('db_connection', $dbConnection) === 'sqlite')>SQLite (Single File)</option>
            </select>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="db_host" class="block text-xs font-medium text-slate-600">DB Host</label>
                <input id="db_host" name="db_host" type="text" value="{{ old('db_host', '127.0.0.1') }}"
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
            </div>
            <div>
                <label for="db_port" class="block text-xs font-medium text-slate-600">DB Port</label>
                <input id="db_port" name="db_port" type="number" value="{{ old('db_port', '3306') }}"
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
            </div>
        </div>

        <div>
            <label for="db_database" class="block text-xs font-medium text-slate-600">Database Name (or SQLite filename)</label>
            <input id="db_database" name="db_database" type="text" value="{{ old('db_database', 'stitch_db') }}" required
                   class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="db_username" class="block text-xs font-medium text-slate-600">DB Username</label>
                <input id="db_username" name="db_username" type="text" value="{{ old('db_username', 'root') }}"
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
            </div>
            <div>
                <label for="db_password" class="block text-xs font-medium text-slate-600">DB Password</label>
                <input id="db_password" name="db_password" type="password"
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
            </div>
        </div>

        <button type="submit" class="w-full rounded-lg bg-blue-950 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-blue-900">
            Test Connection &amp; Continue &rarr;
        </button>
    </form>
@endsection
